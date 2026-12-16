<?php

use App\Models\Product;
use App\Models\User;

it('renders the storefront home page with featured and latest products', function (): void {
    Product::factory()->count(4)->create();

    $this->get('/')
        ->assertOk()
        ->assertSee('DESTAQUES');
});

it('toggles cart and favorites via authenticated POST routes', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($user)
        ->post(route('cart.toggle', $product))
        ->assertRedirect();

    $this->assertDatabaseHas('carts', [
        'user_id' => $user->id,
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('favorites.toggle', $product))
        ->assertRedirect();

    $this->assertDatabaseHas('favorites', [
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);
});
