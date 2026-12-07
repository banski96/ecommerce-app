<?php

namespace Tests\Feature\Customer\Order;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TestHelpers;
use App\Models\Product;
use App\Models\Order;
use App\Services\OrderPaymentService;
use Stripe\Checkout\Session;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    /**
     * A basic feature test example.
     */

    use RefreshDatabase;

    use TestHelpers;
    public function test_duplicate_payment_processing(): void
    {
        $product = Product::factory()->create([
            'stock_quantity' => 10,
            'reserved_stock' => 2,
        ]);

        $order = Order::factory()->create([
            'payment_status' => 'pending',
            'status' => 'pending',
        ]);

        $order->items()->create([
            'product_id' => $product->product_id,
            'quantity' => 2,
            'unit_price' => 100.00,
        ]);
        $session = Session::constructFrom([
            'id' => 'cs_test_123',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_test_123',
        ]);

        $service = app(OrderPaymentService::class);

         // Act: process the same payment twice.
        $service->markAsPaid($order, $session);
        $service->markAsPaid($order, $session);

        $product->refresh();
        $order->refresh();

        $this->assertSame(8, $product->stock_quantity);
        $this->assertSame(0, $product->reserved_stock);

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);
        $this->assertSame(
            'pi_test_123',
            $order->payment_intent_id
        );
    }
}
