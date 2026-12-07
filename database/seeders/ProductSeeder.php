<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();

        $userId = 1;

        $categoryIds = DB::table('categories')->pluck('id')->toArray();

        if (empty($categoryIds)) {
            $this->command->warn('No categories found. Please run CategorySeeder first.');
            return;
        }

        $units = ['pcs', 'kg', 'g', 'L', 'ml', 'box', 'pack'];

        $products = [];

        for ($i = 1; $i <= 100; $i++) {
            $name = $faker->unique()->words(rand(2, 4), true);
            $name = ucwords($name);

            $products[] = [
                'user_id' => $userId,
                'category_id'    => $faker->randomElement($categoryIds),
                'name'           => $name,
                'sku'            => 'SKU-' . strtoupper(Str::random(8)),
                'description'    => $faker->sentence(rand(10, 20)),
                'quantity'       => $faker->numberBetween(0, 500),
                'minimum_stock'  => $faker->numberBetween(5, 40),
                'unit'           => $faker->randomElement($units),
                'image'          => 'products/' . Str::slug($name) . '-' . $i . '.jpg',
                'created_at'     => now(),
                'updated_at'     => now(),
            ];
        }

        foreach (array_chunk($products, 50) as $chunk) {
            DB::table('products')->insert($chunk);
        }
    }
}