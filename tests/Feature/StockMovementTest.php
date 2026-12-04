<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock = 10): Product
    {
        return Product::create([
            'sku' => 'T-001',
            'name' => 'Test Product',
            'category_id' => Category::create(['name' => 'Test'])->id,
            'unit' => 'piece',
            'cost' => 10,
            'price' => 20,
            'stock' => $stock,
            'reorder_level' => 5,
        ]);
    }

    public function test_stock_in_increases_stock_and_logs_movement(): void
    {
        $product = $this->product(10);
        $user = User::factory()->create();

        (new StockService)->move($product, $user, 'in', 5, 'PO-1');

        $this->assertSame(15, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id, 'type' => 'in', 'quantity' => 5, 'stock_after' => 15,
        ]);
    }

    public function test_stock_out_decreases_stock(): void
    {
        $product = $this->product(10);
        $user = User::factory()->create();

        (new StockService)->move($product, $user, 'out', 4);

        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_stock_out_beyond_available_is_rejected(): void
    {
        $product = $this->product(3);
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        try {
            (new StockService)->move($product, $user, 'out', 4);
        } finally {
            $this->assertSame(3, $product->fresh()->stock);
            $this->assertSame(0, StockMovement::count());
        }
    }

    public function test_low_stock_scope(): void
    {
        $this->product(5); // stock == reorder_level => low
        Product::create([
            'sku' => 'T-002', 'name' => 'Healthy', 'category_id' => Category::first()->id,
            'unit' => 'piece', 'cost' => 1, 'price' => 2, 'stock' => 50, 'reorder_level' => 5,
        ]);

        $this->assertSame(1, Product::lowStock()->count());
    }
}
