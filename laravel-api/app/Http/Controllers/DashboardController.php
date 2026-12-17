<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    private const STATUSES = ['new', 'processing', 'ready', 'shipped', 'delivered', 'cancelled', 'refunded'];

    public function index(Request $request): JsonResponse
    {
        $period = $request->validate([
            'period' => ['sometimes', Rule::in(['all', 'today', '7d', '30d'])],
        ])['period'] ?? 'all';

        $start = match ($period) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(6)->startOfDay(),
            '30d' => now()->subDays(29)->startOfDay(),
            default => null,
        };

        $orders = Order::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->get(['id', 'status', 'total', 'paid_at', 'ready_at']);

        $paid = $orders->whereNotNull('paid_at');
        $revenue = (int) $paid->sum('total');
        $lateOrders = $orders
            ->filter(fn (Order $o) => in_array($o->status, ['new', 'processing'], true)
                && $o->paid_at !== null
                && $o->paid_at->lt(now()->subMinutes(15))
                && $o->ready_at === null)
            ->count();

        $marginQuery = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('payments', 'payments.order_id', '=', 'orders.id')
            ->join('skus', 'skus.id', '=', 'order_items.sku_id')
            ->where('payments.status', 'paid')
            ->whereNotNull('skus.hpp')
            ->selectRaw('SUM(order_items.subtotal - skus.hpp * order_items.qty) as margin');
        if ($start !== null) {
            $marginQuery->where('payments.paid_at', '>=', $start);
        }
        $margin = (int) ($marginQuery->value('margin') ?? 0);

        $inTransit = Order::query()
            ->whereHas('shipment', fn ($q) => $q->whereIn('status', ['picked', 'in_transit']))
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->count();

        $ticketQuery = DB::table('cs_tickets')->whereIn('status', ['open', 'in_progress']);
        if ($start !== null) {
            $ticketQuery->where('created_at', '>=', $start);
        }

        $statusCounts = $orders->countBy('status');
        $statuses = array_map(
            fn (string $status) => ['status' => $status, 'count' => (int) ($statusCounts[$status] ?? 0)],
            self::STATUSES,
        );

        $trend = $paid
            ->groupBy(fn (Order $o) => $o->paid_at->toDateString())
            ->map(fn ($items, string $date) => ['date' => $date, 'revenue' => (int) $items->sum('total')])
            ->sortBy('date')
            ->values()
            ->all();

        $topQuery = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('skus', 'skus.id', '=', 'order_items.sku_id')
            ->join('products', 'products.id', '=', 'skus.product_id')
            ->select('products.name as name', DB::raw('SUM(order_items.qty) as units'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('units')
            ->limit(5);
        if ($start !== null) {
            $topQuery->where('orders.created_at', '>=', $start);
        }
        $topProducts = $topQuery->get()
            ->map(fn ($row) => ['name' => $row->name, 'units' => (int) $row->units])
            ->all();

        $lowStock = DB::table('skus')
            ->join('products', 'products.id', '=', 'skus.product_id')
            ->whereNull('skus.deleted_at')
            ->where('skus.is_active', 1)
            ->where('skus.stock_qty', '<=', 5)
            ->select('skus.code as code', 'products.name as name', 'skus.stock_qty as stock')
            ->orderBy('stock_qty')
            ->limit(5)
            ->get()
            ->map(fn ($row) => ['code' => $row->code, 'name' => $row->name, 'stock' => (int) $row->stock])
            ->all();

        return response()->json([
            'data' => [
                'period' => $period,
                'kpi' => [
                    'revenue' => $revenue,
                    'margin' => $margin,
                    'newOrders' => (int) ($statusCounts['new'] ?? 0),
                    'lateOrders' => $lateOrders,
                    'openTickets' => (int) $ticketQuery->count(),
                    'inTransit' => $inTransit,
                ],
                'trend' => $trend,
                'statuses' => $statuses,
                'topProducts' => $topProducts,
                'lowStock' => $lowStock,
            ],
        ]);
    }
}
