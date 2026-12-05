<?php

namespace Tests\Feature\Integration;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TEMPLATE for Platform team (Must 2 - Issue #34).
 *
 * Added: 2026-12-05 by @alcaraztristan (Group 1 - Platform)
 * Flow: paid order -> admin marks shipment shipped -> order becomes shipped -> tracking email logged -> customer tracking page loads (owner only).
 * Modules: Orders (Group 4), Shipping (Group 9), Notifications (Group 9).
 *
 * Skipped until Shipping Must 2-4 and Notifications Must 2 are merged into develop.
 * Remove the markTestSkipped() line once those dependencies land.
 */
class ShippingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_shipping_an_order_updates_status_notifies_customer_and_shows_tracking(): void
    {
        $this->markTestSkipped('Enable after Shipping team Must 2-4 and Notifications team Must 2 are merged.');

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $otherUser = User::factory()->create(['role' => 'customer']);
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $order->update(['status' => Order::PAID]); // Order::TRANSITIONS requires paid -> shipped

        $shipment = Shipment::where('order_id', $order->id)->firstOrFail();

        $this->actingAs($admin)->post(route('admin.shipments.ship', $shipment), [
            'courier' => 'J&T Express',
            'tracking_number' => 'JT-20261205',
        ])->assertRedirect();

        $this->assertSame(Order::SHIPPED, $order->fresh()->status);
        $this->assertSame('shipped', $shipment->fresh()->status);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_shipped',
        ]);

        $this->actingAs($customer)
            ->get(route('shipping.tracking', $order))
            ->assertOk()
            ->assertSee('JT-20261205');

        $this->actingAs($otherUser)
            ->get(route('shipping.tracking', $order))
            ->assertForbidden();
    }
}
