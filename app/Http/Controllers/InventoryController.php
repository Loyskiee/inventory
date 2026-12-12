<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Http\Requests\StoreInventoryRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
    ) {}

    public function index(Request $request): Response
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

    public function create(Request $request): Response
    {
        Gate::authorize('create', Inventory::class);

        return Inertia::render('Inventory/Create', [
            'products' => $request->user()->products()->orderBy('name')->select('id', 'name')->get(),
        ]);
    }

    public function store(StoreInventoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Inventory::class);

        $data = $request->validated();
        $product = Product::findOrFail((int) $data['product_id']);

        Gate::authorize('update', $product);

        match (MovementType::from($data['type'])) {
            MovementType::In => $this->inventoryService->stockIn($product, (int) $data['quantity'], $data['reason'], $request->user()),
            MovementType::Out => $this->inventoryService->stockOut($product, (int) $data['quantity'], $data['reason'], $request->user()),
            MovementType::Adjust => $this->inventoryService->adjust($product, (int) $data['corrected_quantity'], $data['reason'], $request->user()),
            MovementType::Initial => throw new InvalidArgumentException('Initial stock movements cannot be created manually.'),
        };

        return redirect()->back(fallback: route('inventories.index'))->with('success', 'Inventory updated.');
    }

    public function show(Inventory $inventory): Response
    {
        Gate::authorize('view', $inventory);

        return Inertia::render('Inventory/Show', [
            'inventory' => $inventory->load(['product:id,name,sku', 'user:id,name']),
        ]);
    }
}
