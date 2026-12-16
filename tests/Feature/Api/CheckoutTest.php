<?php

use App\Jobs\SendOrderConfirmationJob;
use App\Mail\OrderConfirmationMail;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

it('completes atomic checkout, reserves stock, clears cart, and queues confirmation email', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $productA = Product::factory()->create(['price' => 100.00, 'stock' => 10, 'sold_count' => 2]);
    $productB = Product::factory()->create(['price' => 50.50, 'stock' => 4, 'sold_count' => 1]);

    Cart::create(['user_id' => $user->id, 'product_id' => $productA->id, 'quantity' => 2]);
    Cart::create(['user_id' => $user->id, 'product_id' => $productB->id, 'quantity' => 1]);

    Sanctum::actingAs($user);

    $response = $this->withHeader('Idempotency-Key', 'checkout-key-001')
        ->postJson('/api/v1/orders');

    $response->assertCreated()
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.total_amount', 250.5)
        ->assertJsonCount(2, 'data.items');

    expect($productA->fresh()->stock)->toBe(8)
        ->and($productA->fresh()->sold_count)->toBe(4)
        ->and($productB->fresh()->stock)->toBe(3)
        ->and($productB->fresh()->sold_count)->toBe(2)
        ->and($user->carts()->count())->toBe(0);

    $orderId = $response->json('data.id');

    Queue::assertPushed(SendOrderConfirmationJob::class, fn (SendOrderConfirmationJob $job): bool => $job->orderId === $orderId);

    // Retrying with the same Idempotency-Key returns the same order without double-charging
    $retry = $this->withHeader('Idempotency-Key', 'checkout-key-001')
        ->postJson('/api/v1/orders');

    $retry->assertCreated()
        ->assertJsonPath('data.id', $orderId);

    expect(Order::count())->toBe(1)
        ->and($productA->fresh()->stock)->toBe(8);
});

it('sends order confirmation mail when confirmation job runs', function (): void {
    Mail::fake();

    $user = User::factory()->create(['email' => 'cliente@aethesa.com']);
    $order = Order::factory()->for($user)->create(['total_amount' => 199.90]);

    (new SendOrderConfirmationJob($order->id))->handle();

    Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($user, $order): bool {
        return $mail->hasTo($user->email) && $mail->order->id === $order->id;
    });
});

it('returns 409 and rolls back completely when stock is insufficient', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $product = Product::factory()->create(['stock' => 1, 'sold_count' => 0]);

    Cart::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 5]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/orders')
        ->assertConflict()
        ->assertJsonPath('error', 'insufficient_stock')
        ->assertJsonPath('details.product_id', $product->id)
        ->assertJsonPath('details.requested', 5)
        ->assertJsonPath('details.available', 1);

    expect($product->fresh()->stock)->toBe(1)
        ->and($user->carts()->count())->toBe(1)
        ->and(Order::count())->toBe(0);

    Queue::assertNothingPushed();
});

it('cancels an order and atomically restores product stock', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 80.00, 'stock' => 10, 'sold_count' => 3]);

    Cart::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 4]);

    Sanctum::actingAs($user);

    $orderId = $this->postJson('/api/v1/orders')->assertCreated()->json('data.id');

    expect($product->fresh()->stock)->toBe(6)
        ->and($product->fresh()->sold_count)->toBe(7);

    $this->postJson("/api/v1/orders/{$orderId}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect($product->fresh()->stock)->toBe(10)
        ->and($product->fresh()->sold_count)->toBe(3);

    $this->postJson("/api/v1/orders/{$orderId}/cancel")
        ->assertConflict()
        ->assertJsonPath('error', 'order_cannot_be_cancelled');
});

it('prevents IDOR when accessing or cancelling another user order', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $order = Order::factory()->for($owner)->create();

    Sanctum::actingAs($intruder);

    $this->getJson("/api/v1/orders/{$order->id}")->assertForbidden();
    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertForbidden();
});
