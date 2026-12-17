<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderStateMachine
{
    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        'new'        => ['processing', 'cancelled'],
        'processing' => ['ready', 'cancelled'],
        'ready'      => ['shipped'],
        'shipped'    => ['delivered'],
        'delivered'  => ['refunded'],
        'cancelled'  => [],
        'refunded'   => [],
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function transition(Order $order, string $to, array $extra = []): Order
    {
        if (! $this->canTransition($order->status, $to)) {
            abort(response()->json([
                'error' => ['code' => 'INVALID_TRANSITION', 'message' => "Transisi {$order->status} → {$to} tidak diizinkan."],
            ], 422));
        }

        $order->fill($extra);
        $order->status = $to;
        $order->save();
        return $order;
    }

    /**
     * Cancel order + kembalikan stok (FR-020/030). Hanya sebelum processing untuk customer.
     */
    public function cancel(Order $order, int $actorId, string $reason = 'pelanggan', bool $isAdmin = false): Order
    {
        $allowedFrom = $isAdmin ? ['new', 'processing', 'ready'] : ['new'];
        if (! in_array($order->status, $allowedFrom, true)) {
            $msg = $isAdmin ? 'Order tidak bisa dibatalkan pada status ini.' : 'Order hanya bisa dibatalkan sebelum diproses.';
            abort(response()->json(['error' => ['code' => 'CANCEL_NOT_ALLOWED', 'message' => $msg]], 422));
        }

        return DB::transaction(function () use ($order, $actorId, $reason, $isAdmin) {
            // lock order row
            $order = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            $allowedFrom = $isAdmin ? ['new', 'processing', 'ready'] : ['new'];
            if (! in_array($order->status, $allowedFrom, true)) {
                $message = $isAdmin ? 'Order tidak bisa dibatalkan pada status ini.' : 'Order hanya bisa dibatalkan sebelum diproses.';
                abort(response()->json(['error' => ['code' => 'CANCEL_NOT_ALLOWED', 'message' => $message]], 422));
            }

            // kembalikan stok
            $items = DB::table('order_items')->where('order_id', $order->id)->get();
            foreach ($items as $item) {
                DB::table('skus')->where('id', $item->sku_id)->increment('stock_qty', $item->qty);
            }

            $order->status = 'cancelled';
            $order->cancel_reason = $reason;
            $order->cancelled_by = $actorId;
            $order->save();

            // payment cancelled jika masih pending
            DB::table('payments')->where('order_id', $order->id)->where('status', 'pending')->update(['status' => 'cancelled', 'updated_at' => now()]);

            return $order->fresh(['items', 'payment', 'shipment']);
        });
    }

    public function refund(Order $order): Order
    {
        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            abort(response()->json(['error' => ['code' => 'ORDER_STATE_INVALID', 'message' => 'Order ini tidak dapat direfund.']], 422));
        }

        $order->status = 'refunded';
        $order->save();

        return $order;
    }
}
