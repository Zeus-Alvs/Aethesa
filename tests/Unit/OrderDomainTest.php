<?php

use App\Enums\OrderStatus;
use App\Exceptions\EmptyCartException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\OrderCannotBeCancelledException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CancelOrderService;
use App\Services\CheckoutService;
use Illuminate\Support\Facades\Queue;

it('calculates order item subtotal accurately', function (): void {
    $item = new OrderItem([
        'product_name' => 'Jaqueta Jeans',
        'unit_price' => '159.99',
        'quantity' => 3,
    ]);

    expect($item->subtotal())->toBe(479.97);
});

it('knows when an order is cancellable', function (): void {
    $confirmed = new Order(['status' => OrderStatus::Confirmed]);
    $cancelled = new Order(['status' => OrderStatus::Cancelled]);

    expect($confirmed->isCancellable())->toBeTrue()
        ->and($cancelled->isCancellable())->toBeFalse();
});

it('throws empty cart exception when checking out without items', function (): void {
    $user = User::factory()->create();

    app(CheckoutService::class)->execute($user);
})->throws(EmptyCartException::class);

it('throws insufficient stock exception and rolls back partial decrements', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $productA = Product::factory()->create(['stock' => 5, 'sold_count' => 1, 'price' => 100.00]);
    $productB = Product::factory()->create(['stock' => 1, 'sold_count' => 2, 'price' => 200.00]);

    Cart::create(['user_id' => $user->id, 'product_id' => $productA->id, 'quantity' => 2]);
    Cart::create(['user_id' => $user->id, 'product_id' => $productB->id, 'quantity' => 3]);

    expect(fn () => app(CheckoutService::class)->execute($user))
        ->toThrow(InsufficientStockException::class);

    expect($productA->fresh()->stock)->toBe(5)
        ->and($productA->fresh()->sold_count)->toBe(1)
        ->and($productB->fresh()->stock)->toBe(1)
        ->and($user->carts()->count())->toBe(2)
        ->and(Order::count())->toBe(0);
});

it('throws when trying to cancel an already cancelled order', function (): void {
    $order = Order::factory()->cancelled()->create();

    app(CancelOrderService::class)->execute($order);
})->throws(OrderCannotBeCancelledException::class);
