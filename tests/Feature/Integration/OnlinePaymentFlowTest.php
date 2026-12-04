<?php

namespace Tests\Feature\Integration;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * TEMPLATE for Platform team.
 *
 * Flow: customer checks out online -> gateway sends signed webhook -> payment & order marked paid -> receipt email logged.
 * Modules: Orders (Orders team), Payments (Payments team), Notifications (Notifications team).
 *
 * Skipped until those teams merge their Must items. Remove the markTestSkipped() line then.
 */
class OnlinePaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_online_payment_webhook_marks_order_paid_and_logs_receipt(): void
    {
        $this->markTestSkipped('Enable after Payments team Must 2-3 and Notifications team Must 2 are merged.');

        Http::fake([
            '*/v1/checkouts' => Http::response([
                'id' => 'cs_test_123',
                'checkout_url' => 'http://localhost:9000/pay/cs_test_123',
                'status' => 'open',
            ], 201),
        ]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'online'])
            ->assertRedirect('http://localhost:9000/pay/cs_test_123');

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $payment = Payment::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('cs_test_123', $payment->gateway_reference);

        $rawBody = json_encode([
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'cs_test_123',
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => 'paid',
            ],
        ]);

        // Unsigned / tampered webhooks must be rejected
        $this->call('POST', route('payments.webhook'), [], [], [], [
            'HTTP_X_MOCK_SIGNATURE' => 'invalid-signature',
            'CONTENT_TYPE' => 'application/json',
        ], $rawBody)->assertUnauthorized();

        $signature = app(GatewayClient::class)->expectedSignature($rawBody);

        $this->call('POST', route('payments.webhook'), [], [], [], [
            'HTTP_X_MOCK_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $rawBody)->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame(Order::PAID, $order->fresh()->status);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'payment_confirmed',
        ]);
    }
}
