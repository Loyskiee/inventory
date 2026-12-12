<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
            $userId = 1;

            $categoryNames = [
                'Appetizers',
                'Main Courses',
                'Pasta & Noodles',
                'Pizza',
                'Burgers & Sandwiches',
                'Seafood',
                'Salads',
                'Soups',
                'Desserts',
                'Beverages',
                'Sides',
                'Breakfast',
                'Grilled Items',
                'Vegetarian',
                'Chef Specials',
            ];

            $categories = [];

            foreach ($categoryNames as $name) {
                $categories[] = [
                    'user_id'    => $userId,
                    'name'       => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('categories')->insert($categories);
    }
}
