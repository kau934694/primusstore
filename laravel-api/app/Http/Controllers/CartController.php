<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(Request $request): JsonResponse
    {
        $data = $this->cart->summary(
            $request->user()->id,
            $request->query('voucher_code'),
            $request->query('address_id') ? (int) $request->query('address_id') : null,
        );
        return response()->json(['data' => $data]);
    }

    public function addItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sku_id' => ['required', 'integer'],
            'qty'    => ['required', 'integer', 'min:1'],
        ]);
        $item = $this->cart->addItem($request->user()->id, (int) $data['sku_id'], (int) $data['qty']);
        return response()->json(['data' => $item], 201);
    }

    public function updateItem(Request $request, int $skuId): JsonResponse
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1']]);
        $item = $this->cart->updateItem($request->user()->id, $skuId, (int) $data['qty']);
        return response()->json(['data' => $item]);
    }

    public function removeItem(Request $request, int $skuId): JsonResponse
    {
        $this->cart->removeItem($request->user()->id, $skuId);
        return response()->json(['data' => null]);
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code'       => ['required', 'string', 'max:40'],
            'address_id' => ['nullable', 'integer'],
        ]);
        $summary = $this->cart->summary(
            $request->user()->id,
            $data['code'],
            isset($data['address_id']) ? (int) $data['address_id'] : null,
        );
        // validateVoucher already throws 422 if invalid
        return response()->json(['data' => [
            'valid' => true,
            'voucher' => $summary['voucher'],
            'discount' => $summary['discount'],
            'subtotal' => $summary['subtotal'],
            'shipping_cost' => $summary['shipping_cost'],
            'total' => $summary['total'],
        ]]);
    }
}
