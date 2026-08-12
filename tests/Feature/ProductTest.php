<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_products(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
    }

    public function test_authenticated_users_can_list_paginated_products(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Product::factory()->count(16)->create();

        $response = $this->getJson('/api/products?size=15&page=0');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'data' => [
                    'data',
                    'meta',
                ],
            ]);

        $this->assertCount(15, $response->json('data.data'));
        $this->assertSame(15, $response->json('data.meta.size'));
        $this->assertSame(0, $response->json('data.meta.page'));
    }

    public function test_authenticated_users_can_create_products_and_sync_suppliers(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $category = Category::factory()->create();
        $suppliers = Supplier::factory()->count(2)->create();

        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'Mechanical Keyboard',
            'sku' => 'kb-001',
            'description' => 'Wireless mechanical keyboard',
            'price' => 299.90,
            'stock_quantity' => 50,
            'status' => 'active',
            'supplier_ids' => $suppliers->pluck('id')->all(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Product created')
            ->assertJsonPath('data.sku', 'KB-001')
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('products', [
            'sku' => 'KB-001',
            'name' => 'Mechanical Keyboard',
        ]);

        $this->assertDatabaseHas('product_supplier', [
            'supplier_id' => $suppliers[0]->id,
        ]);
    }

    public function test_product_validation_rejects_invalid_data(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/products', [
            'category_id' => 999999,
            'sku' => 'kb-001',
            'price' => -1,
            'stock_quantity' => -5,
            'status' => 'broken',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'data' => [],
            ])
            ->assertSee('The selected category id is invalid.', false);
    }

    public function test_authenticated_users_can_show_products_with_relationships(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $product = Product::factory()
            ->for(Category::factory())
            ->create();

        $product->suppliers()->attach(Supplier::factory()->create());

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonStructure([
                'data' => [
                    'category',
                    'suppliers',
                ],
            ]);
    }

    public function test_authenticated_users_can_update_products_and_supplier_sync_is_optional(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create([
            'sku' => 'kb-100',
        ]);

        $existingSupplier = Supplier::factory()->create();
        $product->suppliers()->attach($existingSupplier);

        $newSupplier = Supplier::factory()->create();

        $response = $this->patchJson("/api/products/{$product->id}", [
            'name' => 'Updated Keyboard',
            'sku' => 'kb-101',
            'supplier_ids' => [$newSupplier->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sku', 'KB-101')
            ->assertJsonPath('data.name', 'Updated Keyboard');

        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $newSupplier->id,
        ]);

        $this->assertDatabaseMissing('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $existingSupplier->id,
        ]);
    }

    public function test_partial_update_without_supplier_ids_keeps_existing_suppliers(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $product = Product::factory()->for(Category::factory())->create();
        $supplier = Supplier::factory()->create();
        $product->suppliers()->attach($supplier);

        $this->patchJson("/api/products/{$product->id}", [
            'name' => 'Renamed Product',
        ])->assertOk();

        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
        ]);
    }

    public function test_authenticated_users_can_filter_products_by_category_price_and_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $categoryA = Category::factory()->create();
        $categoryB = Category::factory()->create();

        Product::factory()->for($categoryA)->create([
            'price' => 25,
            'stock_quantity' => 12,
        ]);

        Product::factory()->for($categoryA)->create([
            'price' => 75,
            'stock_quantity' => 0,
        ]);

        Product::factory()->for($categoryB)->create([
            'price' => 50,
            'stock_quantity' => 5,
        ]);

        $response = $this->getJson("/api/products?category_id={$categoryA->id}&min_price=20&max_price=30&stock_level=in_stock&size=15&page=0");

        $response->assertOk();

        $this->assertCount(1, $response->json('data.data'));
        $this->assertSame($categoryA->id, $response->json('data.data.0.category.id'));
    }

    public function test_authenticated_users_can_soft_delete_products(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $product = Product::factory()->for(Category::factory())->create();

        $this->deleteJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Product deleted');

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);

        $this->getJson("/api/products/{$product->id}")->assertNotFound();
    }
}
