<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\EmptyCartException;
use App\Exceptions\InsufficientStockException;
use App\Jobs\SendOrderConfirmationJob;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function execute(User $user, ?string $idempotencyKey = null): Order
    {
        if ($idempotencyKey !== null) {
            $existingOrder = Order::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->with('items')
                ->first();

            if ($existingOrder) {
                return $existingOrder;
            }
        }

        /** @var Order $order */
        $order = DB::transaction(function () use ($user, $idempotencyKey): Order {
            $cartItems = $user->carts()
                ->orderBy('product_id')
                ->get();

            if ($cartItems->isEmpty()) {
                throw new EmptyCartException;
            }

            $productIds = $cartItems->pluck('product_id')->all();

            /** @var \Illuminate\Database\Eloquent\Collection<int, Product> $products */
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalAmount = 0.0;
            $itemsPayload = [];

            foreach ($cartItems as $cartItem) {
                /** @var Product|null $product */
                $product = $products->get($cartItem->product_id);

                if (! $product) {
                    throw new InsufficientStockException(
                        productId: $cartItem->product_id,
                        productName: 'Produto indisponível',
                        requested: $cartItem->quantity,
                        available: 0,
                    );
                }

                if ($product->stock < $cartItem->quantity) {
                    throw new InsufficientStockException(
                        productId: $product->id,
                        productName: $product->name,
                        requested: $cartItem->quantity,
                        available: $product->stock,
                    );
                }

                $unitPrice = (float) $product->price;
                $totalAmount += $unitPrice * $cartItem->quantity;

                $itemsPayload[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'quantity' => $cartItem->quantity,
                ];
            }

            foreach ($cartItems as $cartItem) {
                /** @var Product $product */
                $product = $products->get($cartItem->product_id);
                $product->decrement('stock', $cartItem->quantity);
                $product->increment('sold_count', $cartItem->quantity);
            }

            $order = Order::create([
                'user_id' => $user->id,
                'status' => OrderStatus::Confirmed,
                'total_amount' => number_format(round($totalAmount, 2), 2, '.', ''),
                'idempotency_key' => $idempotencyKey,
            ]);

            $order->items()->createMany($itemsPayload);
            $user->carts()->delete();

            DB::afterCommit(function () use ($order): void {
                SendOrderConfirmationJob::dispatch($order->id);
            });

            return $order->load('items');
        });

        return $order;
    }
}
