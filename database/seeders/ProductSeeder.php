<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Database\Seeder;


class ProductSeeder extends Seeder
{
   public function run(): void
    {
        $userId = 1;

        $products = Http::get('https://dummyjson.com/products?limit=100')
            ->json('products', []);

        foreach ($products as $item) {
           $category = Category::firstOrCreate([
                'user_id' => $userId,
                'name'    => ucfirst(str_replace('-', ' ', $item['category'])),
            ]);

            Product::updateOrCreate(
                ['sku' => $item['sku'] ?? 'SKU-' . $item['id']],
                [
                    'user_id'       => $userId,
                    'category_id'   => $category->id,
                    'name'          => $item['title'],
                    'description'   => $item['description'],
                    'quantity'      => $item['stock'] ?? 0,
                    'minimum_stock' => $item['minimumOrderQuantity'] ?? 5,
                    'unit'          => 'pcs',
                    'image'         => $item['thumbnail'],
                ]
            );
        }
    }
}