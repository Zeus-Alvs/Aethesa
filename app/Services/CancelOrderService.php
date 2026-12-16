<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\OrderCannotBeCancelledException;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CancelOrderService
{
    public function execute(Order $order): Order
    {
        /** @var Order $cancelledOrder */
        $cancelledOrder = DB::transaction(function () use ($order): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            if (! $lockedOrder->isCancellable()) {
                throw new OrderCannotBeCancelledException;
            }

            $productIds = $lockedOrder->items
                ->pluck('product_id')
                ->filter()
                ->sort()
                ->values()
                ->all();

            if ($productIds !== []) {
                /** @var \Illuminate\Database\Eloquent\Collection<int, Product> $products */
                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id === null) {
                        continue;
                    }

                    /** @var Product|null $product */
                    $product = $products->get($item->product_id);

                    if ($product) {
                        $product->increment('stock', $item->quantity);
                        $product->update([
                            'sold_count' => max(0, $product->sold_count - $item->quantity),
                        ]);
                    }
                }
            }

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            return $lockedOrder->refresh()->load('items');
        });

        return $cancelledOrder;
    }
}
