<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Sku;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function activeCart(int $userId): Cart
    {
        return Cart::firstOrCreate(['user_id' => $userId, 'status' => 'active']);
    }

    public function addItem(int $userId, int $skuId, int $qty): CartItem
    {
        $cart = $this->activeCart($userId);
        $sku = Sku::with('product:id,weight_grams,is_active,status')->find($skuId);
        if (! $sku || ! $sku->is_active) {
            abort(response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'SKU tidak ditemukan.']], 404));
        }
        if (! $sku->product || ! $sku->product->is_active) {
            abort(response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak aktif.']], 404));
        }

        $item = CartItem::where('cart_id', $cart->id)->where('sku_id', $skuId)->first();
        $newQty = ($item?->qty ?? 0) + $qty;

        $this->assertStock($sku, $newQty);

        if ($item) {
            $item->qty = $newQty;
            $item->save();
            return $item;
        }

        return CartItem::create(['cart_id' => $cart->id, 'sku_id' => $skuId, 'qty' => $newQty]);
    }

    public function updateItem(int $userId, int $skuId, int $qty): CartItem
    {
        $cart = $this->activeCart($userId);
        $item = CartItem::where('cart_id', $cart->id)->where('sku_id', $skuId)->first();
        if (! $item) {
            abort(response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Item keranjang tidak ditemukan.']], 404));
        }
        $sku = Sku::find($skuId);
        if (! $sku) {
            abort(response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'SKU tidak ditemukan.']], 404));
        }
        $this->assertStock($sku, $qty);
        $item->qty = $qty;
        $item->save();
        return $item;
    }

    public function removeItem(int $userId, int $skuId): void
    {
        $cart = $this->activeCart($userId);
        CartItem::where('cart_id', $cart->id)->where('sku_id', $skuId)->delete();
    }

    /**
     * @return array{subtotal:int,shipping_cost:int,discount:int,total:int,items:array<int,mixed>,voucher:mixed}
     */
    public function summary(int $userId, ?string $voucherCode = null, ?int $addressId = null): array
    {
        $cart = $this->activeCart($userId);
        $items = CartItem::query()
            ->where('cart_id', $cart->id)
            ->with(['sku.product:id,name,price,weight_grams,is_active'])
            ->get();

        $subtotal = 0;
        $totalWeight = 0;
        $lines = [];
        foreach ($items as $item) {
            $sku = $item->sku;
            $product = $sku?->product;
            $unitPrice = (int) ($product->price ?? 0);
            $lineTotal = $unitPrice * $item->qty;
            $subtotal += $lineTotal;
            $totalWeight += ((int) ($product->weight_grams ?? 0)) * $item->qty;
            $lines[] = [
                'sku_id' => $item->sku_id,
                'sku_code' => $sku->code ?? null,
                'product_id' => $product->id ?? null,
                'product_name' => $product->name ?? null,
                'qty' => $item->qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'weight_grams' => (int) ($product->weight_grams ?? 0),
                'stock_qty' => (int) ($sku->stock_qty ?? 0),
            ];
        }

        $shipping = 0;
        if ($addressId) {
            $address = Address::with('zone')->where('id', $addressId)->where('user_id', $userId)->first();
            if ($address && $address->is_active && $address->zone && $address->zone->is_active) {
                $shipping = (int) $address->zone->base_rate + ((int) $address->zone->per_gram_rate * $totalWeight);
            }
        }

        $discount = 0;
        $voucherData = null;
        if ($voucherCode) {
            $voucher = $this->validateVoucher($voucherCode, $subtotal, $this->totalQty($items), $shipping);
            $discount = $this->computeDiscount($voucher, $subtotal, $shipping);
            $voucherData = ['id' => $voucher->id, 'code' => $voucher->code, 'type' => $voucher->type, 'value' => (int) $voucher->value];
        }

        $total = max(0, $subtotal + $shipping - $discount);

        return [
            'items' => $lines,
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'discount' => $discount,
            'total' => $total,
            'voucher' => $voucherData,
            'total_weight_grams' => $totalWeight,
        ];
    }

    public function validateVoucher(string $code, int $subtotal, int $totalQty, int $shippingCost): Voucher
    {
        $voucher = Voucher::where('code', $code)->where('is_active', true)->first();
        if (! $voucher) {
            abort(response()->json(['error' => ['code' => 'VOUCHER_INVALID', 'message' => 'Kode voucher tidak ditemukan.']], 422));
        }

        $today = now()->toDateString();
        if ($voucher->valid_from && $today < $voucher->valid_from->toDateString()) {
            abort(response()->json(['error' => ['code' => 'VOUCHER_INVALID', 'message' => 'Voucher belum berlaku.']], 422));
        }
        if ($voucher->valid_until && $today > $voucher->valid_until->toDateString()) {
            abort(response()->json(['error' => ['code' => 'VOUCHER_INVALID', 'message' => 'Voucher sudah kedaluwarsa.']], 422));
        }
        if ($voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit) {
            abort(response()->json(['error' => ['code' => 'VOUCHER_INVALID', 'message' => 'Kuota voucher habis.']], 422));
        }
        if ($subtotal < (int) $voucher->min_purchase) {
            abort(response()->json(['error' => ['code' => 'VOUCHER_INVALID', 'message' => 'Belanja minimum belum terpenuhi.']], 422));
        }
        if ($totalQty < (int) $voucher->min_items) {
            abort(response()->json(['error' => ['code' => 'VOUCHER_INVALID', 'message' => 'Jumlah item minimum belum terpenuhi.']], 422));
        }

        return $voucher;
    }

    public function computeDiscount(Voucher $voucher, int $subtotal, int $shippingCost): int
    {
        return match ($voucher->type) {
            'percentage' => (int) floor($subtotal * ((int) $voucher->value) / 100),
            'fixed' => min((int) $voucher->value, $subtotal),
            'free_shipping' => $shippingCost,
            default => 0,
        };
    }

    private function assertStock(Sku $sku, int $qty): void
    {
        if ($qty > $sku->stock_qty) {
            abort(response()->json([
                'error' => [
                    'code' => 'STOCK_INSUFFICIENT',
                    'message' => 'Stok tidak mencukupi.',
                    'details' => ['sku_id' => $sku->id, 'available' => $sku->stock_qty, 'requested' => $qty],
                ],
            ], 409));
        }
    }

    private function totalQty($items): int
    {
        $n = 0;
        foreach ($items as $item) $n += (int) $item->qty;
        return $n;
    }
}
