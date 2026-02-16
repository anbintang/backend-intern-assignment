<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_order_with_active_products_only(): void
    {
        $p1 = Product::factory()->create(['status' => 'active', 'price' => 500000]);
        $p2 = Product::factory()->create(['status' => 'active', 'price' => 250000]);

        $res = $this->postJson('/api/orders', [
            'name' => 'Budi Santoso',
            'email' => 'budi@mail.com',
            'items' => [
                ['product_id' => $p1->id, 'qty' => 1],
                ['product_id' => $p2->id, 'qty' => 1],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.customer.name', 'Budi Santoso')
            ->assertJsonPath('data.summary.items_count', 2)
            ->assertJsonPath('data.summary.total_price', '750000.00');
    }
}