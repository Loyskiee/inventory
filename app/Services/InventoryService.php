<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    private const int MAX_QUANTITY = 2147483647;

    public function stockIn(Product $product, int $quantity, string $reason, User $user): Inventory
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be positive.']);
        }

        return $this->applyMovement($product, MovementType::In, $reason, $user, function (int $before) use ($quantity): array {
            $after = $before + $quantity;

            if ($after > self::MAX_QUANTITY) {
                throw ValidationException::withMessages(['quantity' => 'Resulting stock exceeds the maximum allowed quantity.']);
            }

            return [$quantity, $after];
        });
    }

    public function stockOut(Product $product, int $quantity, string $reason, User $user): Inventory
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be positive.']);
        }

        return $this->applyMovement($product, MovementType::Out, $reason, $user, function (int $before) use ($quantity): array {
            if ($quantity > $before) {
                throw ValidationException::withMessages(['quantity' => 'Cannot exceed available stock.']);
            }

            return [$quantity, $before - $quantity];
        });
    }

    public function adjust(Product $product, int $correctedQuantity, string $reason, User $user): Inventory
    {
        if ($correctedQuantity < 0) {
            throw ValidationException::withMessages(['corrected_quantity' => 'Quantity cannot be negative.']);
        }

        if ($correctedQuantity > self::MAX_QUANTITY) {
            throw ValidationException::withMessages(['corrected_quantity' => 'Quantity exceeds the maximum allowed limit.']);
        }

        return $this->applyMovement($product, MovementType::Adjust, $reason, $user, function (int $before) use ($correctedQuantity): array {
            if ($before === $correctedQuantity) {
                throw ValidationException::withMessages(['corrected_quantity' => 'Corrected quantity is same as current.']);
            }

            return [abs($correctedQuantity - $before), $correctedQuantity];
        });
    }

    public function recordInitialStock(Product $product, int $quantity, User $user): Inventory
    {
        return Inventory::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => MovementType::Initial,
            'quantity' => $quantity,
            'reason' => 'Initial stock',
            'before_quantity' => 0,
            'after_quantity' => $quantity,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Inventory>
     */
    public function getRecentForUser(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';

        return Inventory::where('user_id', $user->id)
            ->with(['product:id,name,sku', 'user:id,name'])
            ->when($search !== '', function ($q) use ($search): void {
                // Use '!' as ESCAPE so wildcard escaping works identically on MySQL and SQLite.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

                $q->where(fn ($q) => $q->whereRaw("reason LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('product', fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("sku LIKE ? ESCAPE '!'", [$like])));
            })
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['product_id'] ?? null, fn ($q, $id) => $q->where('product_id', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Inventory>
     */
    public function getLatestForUser(User $user, int $limit = 5): Collection
    {
        return Inventory::where('user_id', $user->id)
            ->with(['product:id,name,sku', 'user:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  Closure(int): array{0: int, 1: int}  $compute
     */
    private function applyMovement(Product $product, MovementType $type, string $reason, User $user, Closure $compute): Inventory
    {
        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw ValidationException::withMessages(['reason' => 'Reason is required.']);
        }

        return DB::transaction(function () use ($product, $type, $trimmedReason, $user, $compute): Inventory {
            $fresh = Product::where('id', $product->id)->lockForUpdate()->firstOrFail();
            $before = $fresh->quantity;
            [$movementQuantity, $after] = $compute($before);

            $fresh->update(['quantity' => $after]);

            return Inventory::create([
                'product_id' => $fresh->id,
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $movementQuantity,
                'reason' => $trimmedReason,
                'before_quantity' => $before,
                'after_quantity' => $after,
            ]);
        });
    }
}
