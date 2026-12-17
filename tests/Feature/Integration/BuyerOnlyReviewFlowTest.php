<?php

namespace Tests\Feature\Integration;

use App\Contracts\OrderServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Reviews\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Platform integration test (Stretch - Issue #34).
 *
 * Flow: non-buyer gets 403 -> delivered buyer posts rating 1-5 -> review shows on product page -> admin hides review on /admin/reviews.
 * Modules: Orders (Group 4), Catalog (Group 2), Reviews (Group 8).
 *
 * Enabled after Reviews Must 1-4 (#94, #96, #103, #104) merged into develop.
 */
class BuyerOnlyReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_only_delivered_buyers_can_review_and_admin_can_hide_reviews(): void
    {
        // Arrange: a non-buyer customer, a buyer customer, an admin, and a seeded product
        $nonBuyer = User::factory()->create(['role' => 'customer']);
        $buyer = User::factory()->create(['role' => 'customer']);
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $orders = app(OrderServiceInterface::class);

        $this->assertFalse($orders->hasPurchased($nonBuyer->id, $product->id));

        // 1. Non-buyer gets 403 when trying to post a review
        $this->actingAs($nonBuyer)
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Never bought this product.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('reviews', [
            'product_id' => $product->id,
            'user_id' => $nonBuyer->id,
        ]);

        // 2. Buyer purchases the product and order is delivered (completed)
        $this->actingAs($buyer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($buyer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect();

        $order = Order::where('user_id', $buyer->id)->firstOrFail();
        $orders->updateStatus($order->id, Order::PAID);
        $orders->updateStatus($order->id, Order::SHIPPED);
        $orders->updateStatus($order->id, Order::COMPLETED);

        $this->assertTrue($orders->hasPurchased($buyer->id, $product->id));

        // Delivered buyer posts a rating (1-5)
        $comment = 'Freshly roasted and aromatic!';

        $this->actingAs($buyer)
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => $comment,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'rating' => 5,
            'comment' => $comment,
            'is_approved' => true,
        ]);

        // 3. Approved review shows on the product page
        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee($comment)
            ->assertSee($buyer->name);

        // 4. Admin sees and hides the review on /admin/reviews
        $review = Review::where('product_id', $product->id)
            ->where('user_id', $buyer->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee($comment);

        $this->actingAs($admin)
            ->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect();

        $this->assertFalse($review->fresh()->is_approved);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertDontSee($comment);
    }
}
