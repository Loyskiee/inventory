<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(rand(2, 4), true);

        return [
        'category_id'   => fake()->numberBetween(1, 8), 
        'name'          => ucwords($name),
        'sku'           => 'SKU-' . strtoupper(Str::random(8)),
        'description'   => fake()->sentence(rand(8, 18)),
        'quantity'      => fake()->numberBetween(0, 500),
        'minimum_stock' => fake()->numberBetween(5, 50),
        'unit'          => fake()->randomElement(['pcs', 'kg', 'g', 'L', 'ml', 'pack', 'box', 'bottle', 'can', 'dozen']),
        'image'         => 'products/' . Str::slug($name) . '.jpg',
    ];
    }
}
