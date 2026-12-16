<?php

use App\Models\Product;

it('lists paginated products with search, stock filter, and sorting', function (): void {
    Product::factory()->create([
        'name' => 'Jaqueta Urbana',
        'price' => 150.00,
        'stock' => 10,
        'sold_count' => 50,
    ]);
    Product::factory()->create([
        'name' => 'Calça Cargo',
        'price' => 250.00,
        'stock' => 0,
        'sold_count' => 5,
    ]);

    $this->getJson('/api/v1/products?sort=best_sellers&in_stock=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Jaqueta Urbana')
        ->assertJsonPath('data.0.in_stock', true);

    $this->getJson('/api/v1/products?search=Cargo')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Calça Cargo');
});

it('shows a single product and returns 404 when missing', function (): void {
    $product = Product::factory()->create(['name' => 'Bucket Hat']);

    $this->getJson("/api/v1/products/{$product->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $product->id)
        ->assertJsonPath('data.name', 'Bucket Hat');

    $this->getJson('/api/v1/products/999999')
        ->assertNotFound();
});
