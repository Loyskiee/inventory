<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
   public function run(): void
    {
        $userId = 1;

        $categorySlugs = Http::get('https://dummyjson.com/products/category-list')->json() ?? [];

        $categories = [];

        foreach ($categorySlugs as $slug) {
            $categories[] = [
                'user_id'    => $userId,
                'name'       => ucwords(str_replace('-', ' ', $slug)),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('categories')->insert($categories);
    }
}
