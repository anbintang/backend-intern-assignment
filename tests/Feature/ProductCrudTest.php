<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        // CREATE
        $res = $this->postJson('/api/products', [
            'name' => 'Keyboard',
            'description' => 'Mechanical',
            'price' => 500000,
            'status' => 'active',
        ]);
        $res->assertStatus(201)->assertJsonPath('data.name', 'Keyboard');

        $productId = $res->json('data.id');
        $this->assertDatabaseHas('products', ['id' => $productId, 'status' => 'active']);

        // UPDATE
        $res = $this->putJson("/api/products/{$productId}", [
            'name' => 'Keyboard V2',
            'description' => 'Mechanical V2',
            'price' => 600000,
            'status' => 'inactive',
        ]);
        $res->assertOk()->assertJsonPath('data.name', 'Keyboard V2');
        $this->assertDatabaseHas('products', ['id' => $productId, 'status' => 'inactive']);

        // DELETE
        $res = $this->deleteJson("/api/products/{$productId}");
        $res->assertOk();
        $this->assertDatabaseMissing('products', ['id' => $productId]);
    }
}