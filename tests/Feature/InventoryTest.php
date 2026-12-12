<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Enums\ProductUnit;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(User $user, int $quantity = 10, array $overrides = []): Product
    {
        return Product::factory()->create([
            'user_id' => $user->id,
            'category_id' => null,
            'quantity' => $quantity,
            'unit' => ProductUnit::PCS,
            ...$overrides,
        ]);
    }

    public function test_guests_cannot_access_inventory_routes(): void
    {
        $this->get(route('inventories.index'))->assertRedirect(route('login'));
        $this->post(route('inventories.store'), [])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_record_stock_in(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 10);

        $response = $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 5,
            'reason' => '  Supplier delivery  ',
        ]);

        $response->assertRedirect(route('inventories.index'));
        $response->assertSessionHas('success');

        $this->assertSame(15, $product->fresh()->quantity);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => MovementType::In->value,
            'quantity' => 5,
            'before_quantity' => 10,
            'after_quantity' => 15,
            'reason' => 'Supplier delivery',
        ]);
    }

    public function test_authenticated_user_can_record_stock_out_and_cannot_exceed_available_stock(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 10);

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 4,
            'reason' => 'Order fulfillment',
        ])->assertRedirect(route('inventories.index'));

        $this->assertSame(6, $product->fresh()->quantity);

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 7,
            'reason' => 'Too much',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(6, $product->fresh()->quantity);
        $this->assertSame(1, Inventory::where('product_id', $product->id)->count());
    }

    public function test_authenticated_user_can_adjust_stock_up_and_down_including_zero(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 10);

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'corrected_quantity' => 18,
            'reason' => 'Cycle count found extra boxes',
        ])->assertRedirect(route('inventories.index'));

        $this->assertSame(18, $product->fresh()->quantity);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'type' => MovementType::Adjust->value,
            'quantity' => 8,
            'before_quantity' => 10,
            'after_quantity' => 18,
        ]);

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'corrected_quantity' => 0,
            'reason' => 'Damaged stock write-off',
        ])->assertRedirect(route('inventories.index'));

        $this->assertSame(0, $product->fresh()->quantity);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'type' => MovementType::Adjust->value,
            'quantity' => 18,
            'before_quantity' => 18,
            'after_quantity' => 0,
        ]);
    }

    public function test_adjust_rejects_unchanged_quantity_on_corrected_quantity_field(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 10);

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'corrected_quantity' => 10,
            'reason' => 'No actual change',
        ])->assertSessionHasErrors('corrected_quantity');

        $this->assertSame(0, Inventory::count());
    }

    public function test_manual_initial_movement_type_is_rejected_by_validation(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 10);

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'initial',
            'quantity' => 5,
            'reason' => 'Spoofed initial',
        ])->assertSessionHasErrors('type');

        $this->assertSame(10, $product->fresh()->quantity);
    }

    public function test_out_of_range_quantities_are_rejected(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 2147483640);

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 2147483648,
            'reason' => 'Exceeds int max',
        ])->assertSessionHasErrors('quantity');

        $this->actingAs($user)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 10,
            'reason' => 'Overflows current stock',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(2147483640, $product->fresh()->quantity);
    }

    public function test_user_cannot_modify_another_users_product_or_view_their_movements(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $product = $this->createProduct($owner, quantity: 10);
        $movement = Inventory::factory()->create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($other)->post(route('inventories.store'), [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 5,
            'reason' => 'Unauthorized',
        ])->assertSessionHasErrors('product_id');

        $this->actingAs($other)
            ->get(route('inventories.show', $movement))
            ->assertForbidden();
    }

    public function test_inventory_history_escapes_like_wildcards_and_orders_same_second_movements(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 20, overrides: ['name' => 'Widget', 'sku' => 'WID-0001']);
        $timestamp = now();

        $first = Inventory::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'reason' => '1000 units received',
            'created_at' => $timestamp,
        ]);
        $second = Inventory::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'reason' => '100% damaged box',
            'created_at' => $timestamp,
        ]);

        $this->actingAs($user)
            ->get(route('inventories.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('InventoryHistory')
                ->where('movements.data.0.id', $second->id)
                ->where('movements.data.1.id', $first->id)
            );

        $this->actingAs($user)
            ->get(route('inventories.index', ['search' => '100%']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('movements.data', 1)
                ->where('movements.data.0.id', $second->id)
            );
    }

    public function test_update_and_destroy_inventory_routes_and_policies_are_disabled(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 10);
        $movement = Inventory::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($user)->put("/inventories/{$movement->id}", ['reason' => 'Tampered'])->assertMethodNotAllowed();
        $this->actingAs($user)->delete("/inventories/{$movement->id}")->assertMethodNotAllowed();

        $this->assertFalse(Gate::forUser($user)->allows('update', $movement));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $movement));
    }

    public function test_create_and_show_pages_render_for_owner_without_leaking_user_email(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct($user, quantity: 10);
        $movement = Inventory::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($user)->get(route('inventories.create'))->assertOk();

        $this->actingAs($user)
            ->get(route('inventories.show', $movement))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Inventory/Show')
                ->where('inventory.id', $movement->id)
                ->missing('inventory.user.email')
            );
    }

    public function test_product_creation_with_initial_stock_records_initial_movement(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['user_id' => $user->id, 'name' => 'Electronics']);

        $product = app(ProductService::class)->createWithInitialMovement([
            'category_id' => $category->id,
            'name' => 'USB Cable',
            'sku' => 'ELE-0001',
            'quantity' => 12,
            'minimum_stock' => 3,
            'unit' => ProductUnit::PCS->value,
        ], $user);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => MovementType::Initial->value,
            'quantity' => 12,
            'before_quantity' => 0,
            'after_quantity' => 12,
            'reason' => 'Initial stock',
        ]);
    }
}
