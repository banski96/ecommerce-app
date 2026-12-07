<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\CheckoutService;
use App\Models\Order;
use Illuminate\Http\Request;
use Stripe\Webhook;
use App\Services\OrderPaymentService;

class StripeWebhookController extends Controller
{
    public function __construct(
        private CheckoutService $checkoutService,
        private OrderPaymentService $orderPaymentService
    )
    {
        $this->checkoutService = $checkoutService;
        $this->orderPaymentService = $orderPaymentService;
    }
    public function handle(Request $request)
    {
        \Log::info('Webhook received');
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                $secret
            );
        } catch (\Exception $e) {
            return response('Invalid webhook', 400);
        }

        // ✅ Payment successful
        if ($event->type === 'checkout.session.completed') {

            $session = $event->data->object;

            $orderId = $session->metadata->order_id;

            $order = Order::find($orderId);
            $this->orderPaymentService->markAsPaid($order, $session);

        }
        \Log::info('Webhook fired', ['type' => $event->type]);

        return response('Webhook handled', 200);
    }
}
