<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryRequest;
use App\Http\Requests\UpdateInventoryRequest;
use App\Models\Inventory;
use App\Repositories\ProductRepositoryInterface;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected ProductRepositoryInterface $productRepo
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Inventory::class);

        $perPage = in_array($request->integer('per_page'), [10, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $movements = $this->inventoryService->getRecentForUser(
            $request->user(),
            $request->only('search', 'type', 'product_id'),
            $perPage
        );

        $products = $request->user()->products()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'quantity', 'unit']);

        return Inertia::render('InventoryHistory', [
            'movements' => $movements,
            'products' => $products,
            'filters' => [
                ...$request->only('search', 'type', 'product_id'),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('Inventory/Create', [
            'products' => $request->user()->products()->select('id', 'name')->get(),
        ]);
    }

    public function store(StoreInventoryRequest $request)
    {
        Gate::authorize('create', Inventory::class);

        $data = $request->validated();
        $product = $this->productRepo->find($data['product_id']);

        Gate::authorize('view', $product);

        match ($data['type']) {
            'in' => $this->inventoryService->stockIn($product, $data['quantity'], $data['reason'], $request->user()),
            'out' => $this->inventoryService->stockOut($product, $data['quantity'], $data['reason'], $request->user()),
            'adjustment' => $this->inventoryService->adjust($product, $data['corrected_quantity'], $data['reason'], $request->user()),
            default => throw new \InvalidArgumentException('Invalid movement type'),
        };

        return redirect()->back(fallback: route('inventories.index'))->with('success', 'Inventory updated.');
    }

    public function show(Inventory $inventory)
    {
        Gate::authorize('view', $inventory);

        return Inertia::render('Inventory/Show', ['inventory' => $inventory->load(['product', 'user'])]);
    }

    public function edit(Inventory $inventory)
    {
        abort(404);

    }

    public function update(UpdateInventoryRequest $request, Inventory $inventory)
    {
        
    }

    public function destroy()
    {
        abort(404);

    }
}
