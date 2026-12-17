<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\Sku;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Sku $sku;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'orders-admin@test.com',
            'password_hash' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
        ]);
        $customer = User::create([
            'name' => 'Pembeli',
            'email' => 'orders-customer@test.com',
            'password_hash' => Hash::make('password123'),
            'role' => 'customer',
            'status' => 'active',
        ]);
        $zone = Zone::create([
            'name' => 'Zona Test',
            'base_rate' => 10000,
            'per_gram_rate' => 0,
            'is_cod_area' => true,
            'is_active' => true,
        ]);
        $address = Address::create([
            'user_id' => $customer->id,
            'recipient_name' => 'Pembeli',
            'contact_phone' => '08123456789',
            'address' => 'Jl. Contoh',
            'city' => 'Jakarta',
            'zone_id' => $zone->id,
            'is_default' => true,
            'is_active' => true,
        ]);
        $category = Category::create(['name' => 'Order Test', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Kubus Test',
            'description' => 'Produk untuk test order',
            'category_id' => $category->id,
            'price' => 100000,
            'weight_grams' => 100,
            'status' => 'active',
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Standar',
            'price' => 100000,
            'status' => 'active',
            'is_active' => true,
        ]);
        $this->sku = Sku::create([
            'code' => 'ORDER-TEST-1',
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'stock_qty' => 2,
            'is_active' => true,
        ]);
        $this->order = Order::create([
            'order_no' => 'PS-20261217-0001',
            'user_id' => $customer->id,
            'address_id' => $address->id,
            'zone_id' => $zone->id,
            'subtotal' => 100000,
            'shipping_cost' => 10000,
            'discount' => 0,
            'total' => 110000,
            'status' => 'new',
            'is_active' => true,
        ]);
        OrderItem::create([
            'order_id' => $this->order->id,
            'sku_id' => $this->sku->id,
            'qty' => 1,
            'unit_price' => 100000,
            'subtotal' => 100000,
        ]);
        Payment::create(['order_id' => $this->order->id, 'method' => 'qris', 'status' => 'pending']);
        Shipment::create(['order_id' => $this->order->id, 'status' => 'ready']);
    }

    public function test_admin_lists_and_filters_real_orders_with_status_counts(): void
    {
        OrderItem::where('order_id', $this->order->id)->update(['qty' => 2, 'subtotal' => 200000]);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/orders?method=qris&status=new')
            ->assertOk()
            ->assertJsonPath('data.0.order_no', $this->order->order_no)
            ->assertJsonPath('data.0.items_count', 2)
            ->assertJsonPath('meta.status_counts.new', 1)
            ->assertJsonPath('data.0.sla.late', false);
    }

    public function test_admin_search_accepts_reference_number_and_filters_primus_shipments(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/orders?q=%23PRM-20261217-0001&shipping=primus')
            ->assertOk()
            ->assertJsonPath('data.0.order_no', $this->order->order_no);

        Shipment::where('order_id', $this->order->id)->delete();
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/orders?q=%23PRM-20261217-0001&shipping=primus')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_can_filter_failed_transfer_verifications(): void
    {
        Payment::where('order_id', $this->order->id)->update([
            'method' => 'transfer',
            'api_verification_failed' => true,
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/orders?payment_status=verification_failed')
            ->assertOk()
            ->assertJsonPath('data.0.order_no', $this->order->order_no)
            ->assertJsonPath('data.0.api_verification_failed', true);

        $this->actingAs($this->admin)
            ->get('/api/v1/admin/orders/export?payment_status=verification_failed')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_order_status_only_advances_one_step_and_writes_audit(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/status', ['status' => 'ready'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_TRANSITION');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/status', ['status' => 'processing'])
            ->assertOk()
            ->assertJsonPath('data.status', 'processing');
        $this->assertDatabaseHas('audit_logs', [
            'entity' => 'order',
            'entity_id' => $this->order->id,
            'action' => 'status_changed',
        ]);
    }

    public function test_payment_cannot_be_marked_twice_and_refund_requires_reason_and_restocks(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/mark-paid')
            ->assertOk();
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/mark-paid')
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'PAYMENT_ALREADY_PAID');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/refund', [])
            ->assertUnprocessable();
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/refund', [
                'category' => 'pelanggan',
                'detail' => 'Pelanggan membatalkan pesanan.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'refunded');

        $this->assertSame(3, (int) $this->sku->fresh()->stock_qty);
        $this->assertDatabaseHas('payments', ['order_id' => $this->order->id, 'status' => 'refunded']);
        $this->assertDatabaseHas('audit_logs', ['entity' => 'order', 'entity_id' => $this->order->id, 'action' => 'refund']);
    }

    public function test_transfer_api_unavailable_is_audited_before_manual_fallback(): void
    {
        Payment::where('order_id', $this->order->id)->update(['method' => 'transfer']);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/recheck-payment')
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'PAYMENT_API_UNAVAILABLE');
        $this->assertDatabaseHas('payments', ['order_id' => $this->order->id, 'api_verification_failed' => true]);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/mark-paid')
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');
    }

    public function test_admin_cancel_requires_reason_detail_and_restocks(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/cancel', [])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/cancel', [
                'reason' => 'stok',
                'detail' => 'Stok varian tidak mencukupi.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(3, (int) $this->sku->fresh()->stock_qty);
        $this->assertDatabaseHas('audit_logs', [
            'entity' => 'order',
            'entity_id' => $this->order->id,
            'action' => 'cancel',
        ]);
    }

    public function test_admin_tracking_update_is_persisted_with_actor_and_audit(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/tracking', [
                'note' => 'Paket selesai dikemas.',
                'location' => 'Gudang Jakarta',
            ])
            ->assertCreated()
            ->assertJsonPath('data.note', 'Paket selesai dikemas.')
            ->assertJsonPath('data.actor_id', $this->admin->id);

        $this->assertDatabaseHas('audit_logs', [
            'entity' => 'order',
            'entity_id' => $this->order->id,
            'action' => 'tracking_updated',
        ]);
    }

    public function test_cod_is_marked_paid_once_when_order_is_delivered(): void
    {
        Payment::where('order_id', $this->order->id)->update(['method' => 'cod']);

        foreach (['processing', 'ready', 'shipped', 'delivered'] as $status) {
            $this->actingAs($this->admin)
                ->postJson('/api/v1/admin/orders/' . $this->order->order_no . '/status', ['status' => $status])
                ->assertOk();
        }

        $this->assertDatabaseHas('payments', ['order_id' => $this->order->id, 'status' => 'paid']);
        $this->assertDatabaseHas('audit_logs', [
            'entity' => 'payment',
            'action' => 'mark_paid',
        ]);
    }
}
