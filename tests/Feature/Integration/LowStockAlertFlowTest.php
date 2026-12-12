<?php

namespace Tests\Feature\Integration;

use App\Contracts\InventoryServiceInterface;
use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Platform team integration test (Stretch - Issue #34).
 *
 * Flow: order drops stock to/below threshold -> StockLow fired -> InventoryServiceInterface::lowStock() returns product -> admin stock alert email logged.
 * Modules: Orders (Group 4), Inventory (Inventory team), Dashboard (Dashboard team), Notifications (Group 9).
 *
 * Enabled after Inventory Must 2, Dashboard, and Notifications Must 3 (#99) merged.
 */
class LowStockAlertFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_order_dropping_stock_to_threshold_fires_stock_low_and_logs_admin_alert(): void
    {
        // Arrange: a product just above the low-stock threshold
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $threshold = (int) config('inventory.low_stock_threshold', 5);

        $product = Product::firstOrFail();
        $product->update(['stock' => $threshold + 1]);

        $firedForProductIds = [];
        Event::listen(StockLow::class, function (StockLow $event) use (&$firedForProductIds): void {
            $firedForProductIds[] = $event->product->id;
        });

        // Act: customer places an order that drops stock to the threshold
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect();

        // Assert: stock dropped, StockLow fired, lowStock() includes product, and admin alert logged
        $this->assertLessThanOrEqual($threshold, $product->fresh()->stock);
        $this->assertContains($product->id, $firedForProductIds);
        $this->assertTrue(
            app(InventoryServiceInterface::class)->lowStock()->contains('id', $product->id)
        );
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $admin->id,
            'template' => 'stock_low',
        ]);
    }
}
