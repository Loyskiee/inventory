<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(protected InventoryService $inventory) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $base = Product::where('user_id', $user->id);

        $stats = [
            'total_products' => (clone $base)->count(),
            'total_quantity' => (clone $base)->sum('quantity'),
            'low_stock' => (clone $base)->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'minimum_stock')->count(),
            'out_of_stock' => (clone $base)->where('quantity', 0)->count(),
            'categories' => Category::where('user_id', $user->id)->count(),
        ];

        $needsAttention = (clone $base)
            ->where(fn ($q) => $q->where('quantity', 0)->orWhere(fn ($q) => $q->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'minimum_stock')))
            ->with('category:id,name')
            ->orderBy('quantity')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'quantity', 'minimum_stock', 'unit', 'category_id']);

        $products = (clone $base)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'quantity', 'unit']);

        $recentActivity = [
            'data' => $this->inventory->getLatestForUser($user, 5),
        ];

        $topCategories = Category::where('user_id', $user->id)
            ->withCount([
                'products',
                'products as healthy_products_count' => fn ($q) => $q->whereColumn('quantity', '>', 'minimum_stock'),
            ])
            ->withSum('products', 'quantity')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->limit(4)
            ->get(['id', 'name']);

        return Inertia::render('Dashboard', compact('stats', 'needsAttention', 'recentActivity', 'products', 'topCategories'));
    }
}
