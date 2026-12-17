<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\OrderStateMachine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly OrderStateMachine $stateMachine,
    ) {}

    public function checkout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id'     => ['required', 'integer'],
            'payment_method' => ['required', 'in:qris,transfer,cod'],
            'voucher_code'   => ['nullable', 'string', 'max:40'],
        ]);

        $result = $this->checkout->checkout(
            $request->user()->id,
            (int) $data['address_id'],
            $data['payment_method'],
            $data['voucher_code'] ?? null,
        );

        return response()->json([
            'data' => [
                'order' => $result['order'],
                'payment' => $result['payment'],
                'shipment' => $result['shipment'],
            ],
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 24), 100);
        $q = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['payment:id,order_id,method,status', 'shipment:id,order_id,status'])
            ->orderByDesc('id');

        if ($request->filled('status')) $q->where('status', $request->query('status'));

        $p = $q->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $p->items(),
            'meta' => ['pagination' => [
                'page' => $p->currentPage(), 'per_page' => $p->perPage(),
                'total' => $p->total(), 'last_page' => $p->lastPage(),
            ]],
        ]);
    }

    public function show(Request $request, string $orderNo): JsonResponse
    {
        $order = Order::where('order_no', $orderNo)
            ->where('user_id', $request->user()->id)
            ->with(['items.sku.product:id,name', 'payment', 'shipment', 'address'])
            ->first();

        if (! $order) {
            return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Order tidak ditemukan.']], 404);
        }

        return response()->json(['data' => $order]);
    }

    public function cancel(Request $request, string $orderNo): JsonResponse
    {
        $q = Order::where('order_no', $orderNo);
        $isAdmin = $request->user()->role === 'admin';
        if (! $isAdmin) {
            $q->where('user_id', $request->user()->id);
        }
        $order = $q->first();

        if (! $order) {
            return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Order tidak ditemukan.']], 404);
        }

        $data = $request->validate([
            'reason' => ['nullable', 'in:stok,pelanggan,sistem'],
        ]);

        return DB::transaction(function () use ($request, $order, $data, $isAdmin) {
            $before = ['status' => $order->status];
            $order = $this->stateMachine->cancel($order, $request->user()->id, $data['reason'] ?? 'pelanggan', $isAdmin);
            $this->recordAudit($request->user()->id, 'cancel', 'order', $order->id, $before, ['status' => 'cancelled']);

            return response()->json(['data' => $order]);
        });
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:new,processing,ready,shipped,delivered,cancelled,refunded'],
            'payment_status' => ['nullable', 'in:pending,paid,refunded,cancelled,verification_failed'],
            'method' => ['nullable', 'in:qris,transfer,cod'],
            'shipping' => ['nullable', 'in:primus'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Order::query()
            ->with(['user:id,name', 'payment:id,order_id,method,status,is_verified_api,api_verification_failed,paid_at', 'items'])
            ->withSum('items', 'qty')
            ->orderByDesc('created_at');

        if (! empty($filters['status'])) $query->where('status', $filters['status']);
        if (($filters['payment_status'] ?? null) === 'verification_failed') {
            $query->whereHas('payment', fn ($payment) => $payment
                ->where('status', 'pending')
                ->where('api_verification_failed', true));
        } elseif (! empty($filters['payment_status'])) {
            $query->whereHas('payment', fn ($payment) => $payment->where('status', $filters['payment_status']));
        }
        if (! empty($filters['method'])) {
            $query->whereHas('payment', fn ($payment) => $payment->where('method', $filters['method']));
        }
        if (($filters['shipping'] ?? null) === 'primus') $query->whereHas('shipment');
        if (! empty($filters['q'])) {
            $term = $this->normalizeOrderSearch($filters['q']);
            $query->where(function ($orders) use ($term) {
                $orders->where('order_no', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($users) => $users->where('name', 'like', "%{$term}%"));
            });
        }
        if (! empty($filters['from'])) $query->whereDate('created_at', '>=', $filters['from']);
        if (! empty($filters['to'])) $query->whereDate('created_at', '<=', $filters['to']);

        $counts = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
        $page = $query->paginate($filters['per_page'] ?? 20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (Order $order) => [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'status' => $order->status,
                'created_at' => $order->created_at,
                'customer' => $order->user?->name ?? 'Pelanggan',
                'items_count' => (int) $order->items_sum_qty,
                'total' => (int) $order->total,
                'method' => $order->payment?->method,
                'payment_status' => $order->payment?->status,
                'is_verified_api' => (bool) $order->payment?->is_verified_api,
                'api_verification_failed' => (bool) $order->payment?->api_verification_failed,
                'sla' => $this->sla($order),
            ]),
            'meta' => [
                'pagination' => [
                    'page' => $page->currentPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                    'last_page' => $page->lastPage(),
                ],
                'status_counts' => collect(['new', 'processing', 'ready', 'shipped', 'delivered', 'cancelled'])
                    ->mapWithKeys(fn (string $status) => [$status => (int) ($counts[$status] ?? 0)])
                    ->put('all', (int) $counts->sum()),
            ],
        ]);
    }

    public function adminShow(string $orderNo): JsonResponse
    {
        $order = Order::where('order_no', $orderNo)
            ->with([
                'items.sku.product:id,name,weight_grams',
                'items.sku.variant:id,name',
                'payment',
                'shipment',
                'address.zone:id,name',
                'user:id,name',
                'voucher:id,code',
            ])
            ->first();

        if (! $order) return $this->notFound();

        $updates = $order->shipment
            ? DB::table('shipment_updates')
                ->leftJoin('users', 'users.id', '=', 'shipment_updates.actor_id')
                ->where('shipment_updates.shipment_id', $order->shipment->id)
                ->orderByDesc('shipment_updates.created_at')
                ->get([
                    'shipment_updates.id',
                    'shipment_updates.note',
                    'shipment_updates.location',
                    'shipment_updates.created_at',
                    'users.name as actor',
                ])
            : collect();

        $audit = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')
            ->where(function ($query) use ($order) {
                $query->where(function ($orderAudit) use ($order) {
                    $orderAudit->where('audit_logs.entity', 'order')->where('audit_logs.entity_id', $order->id);
                });
                if ($order->payment) {
                    $query->orWhere(fn ($paymentAudit) => $paymentAudit->where('audit_logs.entity', 'payment')->where('audit_logs.entity_id', $order->payment->id));
                }
                if ($order->shipment) {
                    $query->orWhere(fn ($shipmentAudit) => $shipmentAudit->where('audit_logs.entity', 'shipment')->where('audit_logs.entity_id', $order->shipment->id));
                }
            })
            ->orderByDesc('audit_logs.created_at')
            ->limit(50)
            ->get(['audit_logs.action', 'audit_logs.before_snapshot', 'audit_logs.after_snapshot', 'audit_logs.created_at', 'users.name as actor']);

        return response()->json([
            'data' => [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'status' => $order->status,
                'created_at' => $order->created_at,
                'ready_at' => $order->ready_at,
                'sla' => $this->sla($order),
                'subtotal' => (int) $order->subtotal,
                'shipping_cost' => (int) $order->shipping_cost,
                'discount' => (int) $order->discount,
                'total' => (int) $order->total,
                'voucher_code' => $order->voucher?->code,
                'customer' => [
                    'name' => $order->address?->recipient_name ?? $order->user?->name,
                    'phone' => $order->address?->contact_phone,
                    'address' => $order->address?->address,
                    'city' => $order->address?->city,
                    'zone' => $order->address?->zone?->name,
                ],
                'payment' => $order->payment,
                'shipment' => $order->shipment,
                'items' => $order->items->map(fn ($item) => [
                    'id' => $item->id,
                    'product' => $item->sku?->product?->name ?? 'Produk',
                    'variant' => $item->sku?->variant?->name,
                    'sku' => $item->sku?->code,
                    'weight_grams' => (int) ($item->sku?->product?->weight_grams ?? 0),
                    'qty' => (int) $item->qty,
                    'unit_price' => (int) $item->unit_price,
                    'subtotal' => (int) $item->subtotal,
                ]),
                'tracking_updates' => $updates,
                'audit' => $audit->map(fn ($entry) => [
                    'action' => $entry->action,
                    'actor' => $entry->actor ?? 'Sistem',
                    'at' => $entry->created_at,
                    'after' => $entry->after_snapshot ? json_decode($entry->after_snapshot, true) : null,
                ]),
                'couriers' => DB::table('couriers')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function adminTransition(Request $request, string $orderNo): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,processing,ready,shipped,delivered'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        return DB::transaction(function () use ($request, $orderNo, $data) {
            $order = Order::where('order_no', $orderNo)->lockForUpdate()->first();
            if (! $order) return $this->notFound();
            $before = ['status' => $order->status];
            $order = $this->stateMachine->transition($order, $data['status']);
            if ($data['status'] === 'ready') $order->ready_at = now();
            $order->save();
            if ($data['note'] ?? null) $order->shipment?->update(['notes' => $data['note']]);

            if ($data['status'] === 'shipped' && $order->shipment) {
                $order->shipment->update(['status' => 'picked', 'picked_at' => now()]);
            } elseif ($data['status'] === 'delivered' && $order->shipment) {
                $order->shipment->update(['status' => 'delivered', 'delivered_at' => now()]);
            }

            if ($data['status'] === 'delivered' && $order->payment?->method === 'cod' && $order->payment->status === 'pending') {
                $order->payment->update(['status' => 'paid', 'paid_at' => now(), 'verified_by' => $request->user()->id]);
                $order->update(['paid_at' => now()]);
                $this->recordAudit($request->user()->id, 'mark_paid', 'payment', $order->payment->id, ['status' => 'pending'], [
                    'status' => 'paid',
                    'method' => 'cod',
                ]);
            }
            $this->recordAudit($request->user()->id, 'status_changed', 'order', $order->id, $before, [
                'status' => $order->status,
                'note' => $data['note'] ?? null,
            ]);

            return response()->json(['data' => $order->fresh(['payment', 'shipment'])]);
        });
    }

    public function adminMarkPaid(Request $request, string $orderNo): JsonResponse
    {
        return DB::transaction(function () use ($request, $orderNo) {
            $order = Order::where('order_no', $orderNo)->lockForUpdate()->first();
            if (! $order) return $this->notFound();
            $payment = $order->payment()->lockForUpdate()->first();
            if (! $payment) return response()->json(['error' => ['code' => 'PAYMENT_NOT_FOUND', 'message' => 'Pembayaran tidak ditemukan.']], 404);
            if ($payment->status === 'paid') return response()->json(['error' => ['code' => 'PAYMENT_ALREADY_PAID', 'message' => 'Pembayaran sudah lunas.']], 409);
            if ($payment->status !== 'pending') return response()->json(['error' => ['code' => 'PAYMENT_NOT_PENDING', 'message' => 'Pembayaran tidak dapat diverifikasi.']], 422);
            if ($payment->method === 'transfer' && ! $payment->api_verification_failed) {
                return response()->json(['error' => ['code' => 'PAYMENT_API_CHECK_REQUIRED', 'message' => 'Lakukan cek ulang API sebelum verifikasi manual transfer.']], 422);
            }
            if ($payment->method === 'cod' && $order->status !== 'delivered') {
                return response()->json(['error' => ['code' => 'COD_NOT_DELIVERED', 'message' => 'COD baru dapat dilunasi setelah pesanan diterima.']], 422);
            }

            $payment->update(['status' => 'paid', 'paid_at' => now(), 'verified_by' => $request->user()->id, 'is_verified_api' => false, 'api_verification_failed' => false]);
            $order->update(['paid_at' => now()]);
            $this->recordAudit($request->user()->id, 'mark_paid', 'order', $order->id, ['payment_status' => 'pending'], [
                'payment_status' => 'paid',
                'method' => $payment->method,
            ]);

            return response()->json(['data' => $payment->fresh()]);
        });
    }

    public function adminRecheckPayment(Request $request, string $orderNo): JsonResponse
    {
        return DB::transaction(function () use ($request, $orderNo) {
            $order = Order::where('order_no', $orderNo)->lockForUpdate()->first();
            if (! $order) return $this->notFound();
            $payment = $order->payment()->lockForUpdate()->first();
            if (! $payment) return $this->notFound();
            if ($payment->method !== 'transfer') {
                return response()->json(['error' => ['code' => 'PAYMENT_METHOD_INVALID', 'message' => 'Cek ulang API hanya tersedia untuk transfer bank.']], 422);
            }
            if ($payment->status === 'paid') {
                return response()->json(['error' => ['code' => 'PAYMENT_ALREADY_PAID', 'message' => 'Pembayaran sudah lunas.']], 409);
            }

            $payment->update(['api_verification_failed' => true]);
            $this->recordAudit($request->user()->id, 'payment_api_check_failed', 'order', $order->id, null, [
                'method' => $payment->method,
                'message' => 'Integrasi verifikasi bank belum dikonfigurasi.',
            ]);
            return response()->json(['error' => ['code' => 'PAYMENT_API_UNAVAILABLE', 'message' => 'Integrasi verifikasi bank belum dikonfigurasi. Verifikasi manual hanya boleh dilakukan setelah dana dipastikan masuk.']], 503);
        });
    }

    public function adminRefund(Request $request, string $orderNo): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:stok,pelanggan,kualitas,lainnya'],
            'detail' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        return DB::transaction(function () use ($request, $orderNo, $data) {
            $order = Order::where('order_no', $orderNo)->lockForUpdate()->first();
            if (! $order) return $this->notFound();
            $payment = $order->payment()->lockForUpdate()->first();
            if (! $payment || $payment->status !== 'paid') {
                return response()->json(['error' => ['code' => 'REFUND_PAYMENT_REQUIRED', 'message' => 'Refund hanya tersedia untuk pembayaran lunas.']], 422);
            }
            if (in_array($order->status, ['cancelled', 'refunded'], true)) {
                return response()->json(['error' => ['code' => 'ORDER_STATE_INVALID', 'message' => 'Order ini tidak dapat direfund.']], 422);
            }

            $before = ['status' => $order->status, 'payment_status' => $payment->status];
            foreach (DB::table('order_items')->where('order_id', $order->id)->get() as $item) {
                DB::table('skus')->where('id', $item->sku_id)->increment('stock_qty', $item->qty);
            }
            $payment->update(['status' => 'refunded']);
            $this->stateMachine->refund($order);
            $this->recordAudit($request->user()->id, 'refund', 'order', $order->id, $before, [
                'status' => 'refunded',
                'payment_status' => 'refunded',
                'category' => $data['category'],
                'detail' => $data['detail'],
            ]);

            return response()->json(['data' => $order->fresh(['payment'])]);
        });
    }

    public function adminCancel(Request $request, string $orderNo): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'in:stok,pelanggan,sistem'],
            'detail' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        return DB::transaction(function () use ($request, $orderNo, $data) {
            $order = Order::where('order_no', $orderNo)->with('payment')->lockForUpdate()->first();
            if (! $order) return $this->notFound();
            if ($order->payment?->status === 'paid') {
                return response()->json(['error' => ['code' => 'REFUND_REQUIRED', 'message' => 'Pembayaran sudah lunas. Proses refund sesuai kebijakan terlebih dahulu.']], 422);
            }
            $before = ['status' => $order->status];
            $order = $this->stateMachine->cancel($order, $request->user()->id, $data['reason'], true);
            $this->recordAudit($request->user()->id, 'cancel', 'order', $order->id, $before, [
                'status' => 'cancelled',
                'category' => $data['reason'],
                'detail' => $data['detail'],
            ]);

            return response()->json(['data' => $order]);
        });
    }

    public function adminAddTracking(Request $request, string $orderNo): JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:1000'],
            'location' => ['nullable', 'string', 'max:190'],
            'courier_id' => ['nullable', 'integer', 'exists:couriers,id'],
        ]);
        return DB::transaction(function () use ($request, $orderNo, $data) {
            $order = Order::where('order_no', $orderNo)->with('shipment')->lockForUpdate()->first();
            if (! $order || ! $order->shipment) return $this->notFound();

            $updateId = DB::table('shipment_updates')->insertGetId([
                'shipment_id' => $order->shipment->id,
                'note' => $data['note'],
                'location' => $data['location'] ?? null,
                'actor_id' => $request->user()->id,
                'created_at' => now(),
            ]);
            if (isset($data['courier_id'])) $order->shipment->update(['courier_id' => $data['courier_id']]);
            $this->recordAudit($request->user()->id, 'tracking_updated', 'order', $order->id, null, [
                'note' => $data['note'],
                'location' => $data['location'] ?? null,
            ]);

            return response()->json(['data' => DB::table('shipment_updates')->where('id', $updateId)->first()], 201);
        });
    }

    public function adminExport(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:new,processing,ready,shipped,delivered,cancelled,refunded'],
            'payment_status' => ['nullable', 'in:pending,paid,refunded,cancelled,verification_failed'],
            'method' => ['nullable', 'in:qris,transfer,cod'],
            'shipping' => ['nullable', 'in:primus'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $orders = Order::query()->with(['user:id,name', 'payment'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['payment_status'] ?? null, function ($q, $status) {
                if ($status === 'verification_failed') {
                    $q->whereHas('payment', fn ($p) => $p->where('status', 'pending')->where('api_verification_failed', true));
                    return;
                }
                $q->whereHas('payment', fn ($p) => $p->where('status', $status));
            })
            ->when($filters['method'] ?? null, fn ($q, $method) => $q->whereHas('payment', fn ($p) => $p->where('method', $method)))
            ->when(($filters['shipping'] ?? null) === 'primus', fn ($q) => $q->whereHas('shipment'))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(function ($orders) use ($term) {
                $term = $this->normalizeOrderSearch($term);
                $orders->where('order_no', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($users) => $users->where('name', 'like', "%{$term}%"));
            }))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->orderByDesc('created_at')->get();

        return response()->streamDownload(function () use ($orders) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['No. Order', 'Tanggal', 'Pelanggan', 'Total', 'Metode', 'Pembayaran', 'Status']);
            foreach ($orders as $order) {
                fputcsv($output, [
                    $order->order_no,
                    $order->created_at?->toIso8601String(),
                    $order->user?->name,
                    $order->total,
                    $order->payment?->method,
                    $order->payment?->status,
                    $order->status,
                ]);
            }
            fclose($output);
        }, 'primus-orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function sla(Order $order): ?array
    {
        if (! $order->created_at) return null;

        $seconds = $order->created_at->diffInSeconds($order->ready_at ?? now());
        $remaining = max(0, 900 - $seconds);

        return [
            'elapsed_seconds' => $seconds,
            'remaining_seconds' => $remaining,
            'late' => ! in_array($order->status, ['cancelled', 'refunded'], true) && $seconds > 900,
        ];
    }

    private function normalizeOrderSearch(string $term): string
    {
        return preg_replace('/^#?PRM-/i', 'PS-', $term) ?? $term;
    }

    private function recordAudit(int $actorId, string $action, string $entity, int $entityId, ?array $before, ?array $after): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'before_snapshot' => $before ? json_encode($before, JSON_THROW_ON_ERROR) : null,
            'after_snapshot' => $after ? json_encode($after, JSON_THROW_ON_ERROR) : null,
            'created_at' => now(),
        ]);
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Order tidak ditemukan.']], 404);
    }
}
