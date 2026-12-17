<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\Sku;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(private readonly CartService $cartService) {}

    /**
     * Checkout atomik: lock stok, snapshot, buat order+items+payment+shipment, decrement stok.
     * @return array{order:Order,payment:Payment,shipment:Shipment}
     */
    public function checkout(int $userId, int $addressId, string $paymentMethod, ?string $voucherCode = null): array
    {
        return DB::transaction(function () use ($userId, $addressId, $paymentMethod, $voucherCode) {
            $address = Address::with('zone')->where('id', $addressId)->where('user_id', $userId)->first();
            if (! $address || ! $address->is_active) {
                abort(response()->json(['error' => ['code' => 'ADDRESS_INVALID', 'message' => 'Alamat tidak valid.']], 422));
            }
            if (! $address->zone || ! $address->zone->is_active) {
                abort(response()->json(['error' => ['code' => 'ZONE_INVALID', 'message' => 'Zona alamat tidak valid.']], 422));
            }

            $cart = Cart::where('user_id', $userId)->where('status', 'active')->first();
            if (! $cart) {
                abort(response()->json(['error' => ['code' => 'CART_EMPTY', 'message' => 'Keranjang kosong.']], 422));
            }

            $items = CartItem::where('cart_id', $cart->id)->get();
            if ($items->isEmpty()) {
                abort(response()->json(['error' => ['code' => 'CART_EMPTY', 'message' => 'Keranjang kosong.']], 422));
            }

            // Lock SKU rows (urutan id untuk hindari deadlock) — O2
            $skuIds = $items->pluck('sku_id')->sort()->values()->all();
            $skus = Sku::whereIn('id', $skuIds)->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $totalWeight = 0;
            $lines = [];

            foreach ($items as $item) {
                $sku = $skus->get($item->sku_id);
                if (! $sku || ! $sku->is_active) {
                    abort(response()->json(['error' => ['code' => 'SKU_INVALID', 'message' => 'SKU tidak tersedia.']], 422));
                }
                if ($item->qty > $sku->stock_qty) {
                    abort(response()->json([
                        'error' => [
                            'code' => 'STOCK_INSUFFICIENT',
                            'message' => 'Stok tidak mencukupi.',
                            'details' => ['sku_id' => $sku->id, 'available' => $sku->stock_qty, 'requested' => $item->qty],
                        ],
                    ], 409));
                }
                $product = $sku->product()->select('id', 'price', 'weight_grams', 'is_active')->first();
                if (! $product || ! $product->is_active) {
                    abort(response()->json(['error' => ['code' => 'PRODUCT_INACTIVE', 'message' => 'Produk tidak aktif.']], 422));
                }
                $unitPrice = (int) $product->price;
                $lineSubtotal = $unitPrice * $item->qty;
                $subtotal += $lineSubtotal;
                $totalWeight += ((int) $product->weight_grams) * $item->qty;
                $lines[] = ['sku' => $sku, 'qty' => $item->qty, 'unit_price' => $unitPrice, 'subtotal' => $lineSubtotal];
            }

            $shipping = (int) $address->zone->base_rate + ((int) $address->zone->per_gram_rate * $totalWeight);

            $discount = 0;
            $voucherId = null;
            if ($voucherCode) {
                $voucher = $this->cartService->validateVoucher($voucherCode, $subtotal, $items->sum('qty'), $shipping);
                $discount = $this->cartService->computeDiscount($voucher, $subtotal, $shipping);
                $voucherId = $voucher->id;
                // increment used_count (A2 / usage_limit)
                $voucher->increment('used_count');
            }

            $total = max(0, $subtotal + $shipping - $discount);

            $order = Order::create([
                'order_no' => $this->generateOrderNo(),
                'user_id' => $userId,
                'address_id' => $address->id,
                'courier_id' => null,
                'zone_id' => $address->zone_id,
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'discount' => $discount,
                'total' => $total,
                'voucher_id' => $voucherId,
                'status' => 'new',
                'is_active' => true,
            ]);

            foreach ($lines as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'sku_id' => $line['sku']->id,
                    'qty' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $line['subtotal'],
                ]);
                // decrement stok
                $line['sku']->decrement('stock_qty', $line['qty']);
            }

            $payment = Payment::create([
                'order_id' => $order->id,
                'method' => $paymentMethod,
                'status' => 'pending',
            ]);

            $shipment = Shipment::create([
                'order_id' => $order->id,
                'courier_id' => null,
                'status' => 'ready',
            ]);

            $cart->status = 'converted';
            $cart->save();
            CartItem::where('cart_id', $cart->id)->delete();

            return ['order' => $order->fresh(['items.sku.product:id,name', 'payment', 'shipment', 'address']), 'payment' => $payment, 'shipment' => $shipment];
        });
    }

    private function generateOrderNo(): string
    {
        $date = now()->format('Ymd');
        $prefix = 'PS-' . $date . '-';
        $n = (int) DB::table('orders')->where('order_no', 'like', $prefix . '%')->count() + 1;
        $no = $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        // hindari collision jika ada race pada count
        while (DB::table('orders')->where('order_no', $no)->exists()) {
            $n++;
            $no = $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        }
        return $no;
    }
}
