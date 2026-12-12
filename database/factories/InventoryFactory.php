<?php

namespace Database\Factories;

use App\Enums\MovementType;
use App\Enums\ProductUnit;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventory>
 */
class InventoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $user = User::factory();

        return [
            'user_id' => $user,
            'product_id' => Product::factory()->state([
                'user_id' => $user,
                'category_id' => null,
                'unit' => ProductUnit::PCS,
            ]),
            'type' => MovementType::In,
            'quantity' => 5,
            'reason' => fake()->sentence(4),
            'before_quantity' => 10,
            'after_quantity' => 15,
        ];
    }
}
