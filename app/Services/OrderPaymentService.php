<?php

namespace App\Services;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderPaymentService
{
    public function markAsPaid(Order $order, $session): void
    {
        DB::transaction(function () use ($order, $session) {
            $order = Order::with('items')
                ->where('order_id', $order->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Guard 1: Has this order already been processed?
            if ($order->payment_status === 'paid') {
                return;
            }

            // Guard 2: Has Stripe actually confirmed payment?
            if ($session->payment_status !== 'paid') {
                return;
            }

            $orderItems = $order->items;

            foreach ($orderItems as $orderItem){
                $product = Product::where('product_id', $orderItem->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $product->update([
                    'reserved_stock' =>
                        $product->reserved_stock - $orderItem->quantity,
                    'stock_quantity' =>
                        $product->stock_quantity - $orderItem->quantity,
                ]);
            }
            $order->update([
                'payment_status' => 'paid',
                'status' => 'processing',
                'payment_intent_id' => $session->payment_intent,
            ]);
        });
    }
}
