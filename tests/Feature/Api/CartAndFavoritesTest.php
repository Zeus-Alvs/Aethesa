<?php

use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('manages cart items and computes total on the server', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 120.50, 'stock' => 10]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/cart/items', [
        'product_id' => $product->id,
        'quantity' => 2,
    ])->assertCreated()
        ->assertJsonPath('data.quantity', 2)
        ->assertJsonPath('data.subtotal', 241);

    $this->patchJson("/api/v1/cart/items/{$product->id}", [
        'quantity' => 3,
    ])->assertOk()
        ->assertJsonPath('data.quantity', 3);

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('meta.items_count', 3)
        ->assertJsonPath('meta.total_amount', 361.5);

    $this->deleteJson("/api/v1/cart/items/{$product->id}")
        ->assertNoContent();

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('meta.items_count', 0);
});

it('manages favorites isolated per user', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $product = Product::factory()->create();

    Sanctum::actingAs($userA);
    $this->postJson("/api/v1/favorites/{$product->id}")->assertCreated();

    $this->getJson('/api/v1/favorites')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    Sanctum::actingAs($userB);
    $this->getJson('/api/v1/favorites')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    Sanctum::actingAs($userA);
    $this->deleteJson('/api/v1/favorites')->assertNoContent();
    $this->getJson('/api/v1/favorites')->assertJsonCount(0, 'data');
});
