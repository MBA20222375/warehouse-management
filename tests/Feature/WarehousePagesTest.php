<?php

namespace Tests\Feature;

use App\Livewire\Products\Index as ProductsIndex;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WarehousePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/products', '/categories', '/suppliers', '/movements', '/users'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_staff_can_view_main_pages_but_not_users_page(): void
    {
        $staff = User::factory()->create(['role' => 'storekeeper']);

        foreach (['/dashboard', '/products', '/categories', '/suppliers', '/movements'] as $url) {
            $this->actingAs($staff)->get($url)->assertOk();
        }

        $this->actingAs($staff)->get('/users')->assertForbidden();
    }

    public function test_admin_can_view_users_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/users')->assertOk();
    }

    public function test_product_search_filters_results(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Cat']);

        Product::create(['sku' => 'A-1', 'name' => 'Mouse', 'category_id' => $category->id, 'unit' => 'piece', 'cost' => 1, 'price' => 2, 'stock' => 5, 'reorder_level' => 1]);
        Product::create(['sku' => 'B-1', 'name' => 'Keyboard', 'category_id' => $category->id, 'unit' => 'piece', 'cost' => 1, 'price' => 2, 'stock' => 5, 'reorder_level' => 1]);

        Livewire::actingAs($user)->test(ProductsIndex::class)
            ->set('search', 'Mouse')
            ->assertSee('Mouse')
            ->assertDontSee('Keyboard');
    }

    public function test_admin_can_change_a_users_role_but_not_demote_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'storekeeper']);

        $this->actingAs($admin);
        Livewire::test(\App\Livewire\Users\Index::class)
            ->call('setRole', $staff, 'admin');
        $this->assertSame('admin', $staff->fresh()->role);

        Livewire::test(\App\Livewire\Users\Index::class)
            ->call('setRole', $admin, 'storekeeper');
        $this->assertSame('admin', $admin->fresh()->role);
    }
}
