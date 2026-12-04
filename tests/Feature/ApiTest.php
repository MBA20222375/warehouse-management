<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        return Product::create([
            'sku' => 'API-1', 'barcode' => '999000111', 'name' => 'API Item', 'category_id' => Category::create(['name' => 'C'])->id,
            'unit' => 'piece', 'cost' => 5, 'price' => 9, 'stock' => 0, 'reorder_level' => 1,
        ]);
    }

    public function test_requests_without_a_token_are_rejected(): void
    {
        $this->getJson('/api/v1/products')->assertUnauthorized();
    }

    public function test_login_returns_a_working_token(): void
    {
        User::factory()->create(['email' => 'a@b.test', 'password' => 'secret123', 'role' => 'manager']);
        $this->product();

        $token = $this->postJson('/api/v1/login', ['email' => 'a@b.test', 'password' => 'secret123'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/v1/products')->assertOk()->assertJsonPath('data.0.sku', 'API-1');

        $this->postJson('/api/v1/login', ['email' => 'a@b.test', 'password' => 'wrong'])->assertUnprocessable();
    }

    public function test_barcode_lookup_and_stock_movement_by_code(): void
    {
        $p = $this->product();
        Sanctum::actingAs(User::factory()->create(['role' => 'storekeeper']));

        $this->getJson('/api/v1/products/lookup/999000111')->assertOk()->assertJsonPath('name', 'API Item');
        $this->postJson('/api/v1/movements', ['code' => 'API-1', 'type' => 'in', 'quantity' => 12])->assertCreated();
        $this->getJson('/api/v1/products/'.$p->id)->assertOk()->assertJsonPath('stock', 12);
        $this->postJson('/api/v1/movements', ['code' => 'API-1', 'type' => 'out', 'quantity' => 99])->assertUnprocessable();
    }

    public function test_roles_are_enforced_on_the_api(): void
    {
        $this->product();
        Sanctum::actingAs(User::factory()->create(['role' => 'viewer']));
        $this->postJson('/api/v1/movements', ['code' => 'API-1', 'type' => 'in', 'quantity' => 1])->assertForbidden();
        $this->postJson('/api/v1/products', [])->assertForbidden();
    }

    public function test_manager_can_create_a_product_and_read_a_report(): void
    {
        $cat = Category::create(['name' => 'X']);
        Sanctum::actingAs(User::factory()->create(['role' => 'manager']));

        $this->postJson('/api/v1/products', ['sku' => 'N-1', 'name' => 'New', 'category_id' => $cat->id, 'cost' => 1, 'price' => 2])->assertCreated();
        $this->getJson('/api/v1/reports/valuation')->assertOk()->assertJsonStructure(['title', 'headings', 'rows']);
    }
}
