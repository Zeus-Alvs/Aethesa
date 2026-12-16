<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => strtoupper(fake()->unique()->bothify('AET-###??')),
            'name' => fake()->words(4, true),
            'description' => fake()->sentence(12),
            'price' => fake()->randomFloat(2, 39.90, 399.90),
            'stock' => fake()->numberBetween(5, 50),
            'image' => 'images/produto1.jpg',
            'sold_count' => fake()->numberBetween(0, 30),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}
