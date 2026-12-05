<?php

namespace Tests\Feature;

use App\Livewire\Master\Warehouses;
use App\Livewire\Movements\Index as MovementsIndex;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\LowStockNotification;
use App\Services\PurchaseService;
use App\Services\ReorderService;
use App\Services\SalesService;
use App\Services\StockService;
use App\Services\StocktakeService;
use App\Services\TransferService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class WarehouseSystemTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $o = []): Product
    {
        return Product::create($o + [
            'sku' => 'P-'.uniqid(), 'name' => 'Item', 'category_id' => Category::firstOrCreate(['name' => 'C'])->id,
            'unit' => 'piece', 'cost' => 10, 'price' => 20, 'stock' => 0, 'reorder_level' => 5,
        ]);
    }

    private function user(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_every_page_renders_for_admin_with_seed_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->first();

        foreach (['dashboard', 'scan', 'products', 'categories', 'units', 'labels', 'warehouses', 'locations', 'movements', 'adjustments', 'transfers', 'stocktakes',
            'suppliers', 'purchase-orders', 'purchase-orders/create', 'reorder', 'customers', 'sales-orders', 'sales-orders/create',
            'reports', 'reports/valuation', 'reports/movements', 'reports/low-stock', 'reports/expiry', 'activity', 'users', 'api-tokens', 'products/create',
            'products/1', 'products/1/edit', 'purchase-orders/1', 'sales-orders/1', 'stocktakes/1'] as $url) {
            $this->actingAs($admin)->get('/'.$url)->assertOk();
        }
    }

    public function test_viewer_can_read_but_not_write(): void
    {
        $this->seed(DatabaseSeeder::class);
        $viewer = User::where('role', 'viewer')->first();

        foreach (['dashboard', 'products', 'warehouses', 'movements', 'reports/valuation'] as $url) {
            $this->actingAs($viewer)->get('/'.$url)->assertOk();
        }
        foreach (['users', 'products/create', 'adjustments', 'activity', 'purchase-orders/create'] as $url) {
            $this->actingAs($viewer)->get('/'.$url)->assertForbidden();
        }
        $this->actingAs($viewer)->get('/reports/valuation/export/csv')->assertForbidden();
    }

    public function test_storekeeper_can_move_stock_but_not_manage_catalog(): void
    {
        $sk = $this->user('storekeeper');
        $this->actingAs($sk)->get('/movements')->assertOk();
        $this->actingAs($sk)->get('/products/create')->assertForbidden();
        $this->actingAs($sk)->get('/sales-orders/create')->assertForbidden();
    }

    public function test_stock_is_tracked_per_warehouse_and_transfers_keep_totals(): void
    {
        $a = Warehouse::create(['code' => 'A', 'name' => 'A', 'is_default' => true]);
        $b = Warehouse::create(['code' => 'B', 'name' => 'B']);
        $p = $this->product();
        $u = $this->user();
        $stock = app(StockService::class);

        $stock->move($p, $u, 'in', 30, null, null, ['warehouse' => $a]);
        app(TransferService::class)->transfer($a->id, $b->id, $u, [['product_id' => $p->id, 'quantity' => 12]]);

        $this->assertSame(18, $stock->availableIn($p, $a));
        $this->assertSame(12, $stock->availableIn($p, $b));
        $this->assertSame(30, $p->fresh()->stock);
    }

    public function test_transfer_rejects_same_warehouse_and_insufficient_stock(): void
    {
        $a = Warehouse::create(['code' => 'A', 'name' => 'A']);
        $b = Warehouse::create(['code' => 'B', 'name' => 'B']);
        $p = $this->product();
        $u = $this->user();
        app(StockService::class)->move($p, $u, 'in', 5, null, null, ['warehouse' => $a]);

        try {
            app(TransferService::class)->transfer($a->id, $a->id, $u, [['product_id' => $p->id, 'quantity' => 1]]);
            $this->fail('same warehouse accepted');
        } catch (ValidationException) {
        }

        $this->expectException(ValidationException::class);
        app(TransferService::class)->transfer($a->id, $b->id, $u, [['product_id' => $p->id, 'quantity' => 9]]);
    }

    public function test_outgoing_stock_uses_earliest_expiry_first_and_skips_expired_batches(): void
    {
        $wh = Warehouse::create(['code' => 'A', 'name' => 'A', 'is_default' => true]);
        $p = $this->product(['track_batches' => true, 'has_expiry' => true]);
        $u = $this->user();
        $s = app(StockService::class);

        $expired = $s->batch($p, 'OLD', today()->subDay()->toDateString());
        $soon = $s->batch($p, 'SOON', today()->addDays(5)->toDateString());
        $late = $s->batch($p, 'LATE', today()->addDays(90)->toDateString());
        foreach ([[$late, 10], [$soon, 4], [$expired, 7]] as [$b, $q]) {
            $s->move($p, $u, 'in', $q, null, null, ['warehouse' => $wh, 'batch_id' => $b->id]);
        }

        $s->move($p, $u, 'out', 6, null, null, ['warehouse' => $wh]);

        $left = fn (Batch $b) => $b->stockLevels()->sum('quantity');
        $this->assertSame(0, (int) $left($soon));
        $this->assertSame(8, (int) $left($late));
        $this->assertSame(7, (int) $left($expired)); // never auto-picked
    }

    public function test_batch_number_is_required_for_tracked_products(): void
    {
        $p = $this->product(['track_batches' => true]);
        $this->expectException(ValidationException::class);
        app(StockService::class)->move($p, $this->user(), 'in', 5);
    }

    public function test_purchase_order_partial_receiving(): void
    {
        $wh = Warehouse::create(['code' => 'A', 'name' => 'A', 'is_default' => true]);
        $p = $this->product();
        $u = $this->user();
        $po = PurchaseOrder::create(['number' => 'PO-1', 'supplier_id' => Supplier::create(['name' => 'S'])->id, 'warehouse_id' => $wh->id, 'user_id' => $u->id, 'status' => 'ordered']);
        $item = $po->items()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_cost' => 8]);
        $svc = app(PurchaseService::class);

        $svc->receive($po, $u, [['item_id' => $item->id, 'quantity' => 4]]);
        $this->assertSame('partial', $po->fresh()->status);
        $this->assertSame(4, $p->fresh()->stock);

        $svc->receive($po->fresh(), $u, [['item_id' => $item->id, 'quantity' => 6]]);
        $this->assertSame('received', $po->fresh()->status);
        $this->assertSame(10, $p->fresh()->stock);

        $this->expectException(ValidationException::class);
        $svc->receive($po->fresh(), $u, [['item_id' => $item->id, 'quantity' => 1]]);
    }

    public function test_receiving_converts_units_of_measure(): void
    {
        $wh = Warehouse::create(['code' => 'A', 'name' => 'A', 'is_default' => true]);
        $p = $this->product();
        $u = $this->user();
        $po = PurchaseOrder::create(['number' => 'PO-2', 'supplier_id' => Supplier::create(['name' => 'S'])->id, 'warehouse_id' => $wh->id, 'user_id' => $u->id, 'status' => 'ordered']);
        $item = $po->items()->create(['product_id' => $p->id, 'quantity' => 2, 'unit_factor' => 12, 'unit_cost' => 120]);

        app(PurchaseService::class)->receive($po, $u, [['item_id' => $item->id, 'quantity' => 2]]);

        $this->assertSame(24, $p->fresh()->stock);
    }

    public function test_sales_order_dispatch_reduces_stock_and_blocks_oversell(): void
    {
        $wh = Warehouse::create(['code' => 'A', 'name' => 'A', 'is_default' => true]);
        $p = $this->product();
        $u = $this->user();
        app(StockService::class)->move($p, $u, 'in', 10, null, null, ['warehouse' => $wh]);
        $so = SalesOrder::create(['number' => 'SO-1', 'customer_id' => Customer::create(['name' => 'C'])->id, 'warehouse_id' => $wh->id, 'user_id' => $u->id, 'status' => 'confirmed']);
        $item = $so->items()->create(['product_id' => $p->id, 'quantity' => 15, 'unit_price' => 20]);

        try {
            app(SalesService::class)->dispatch($so, $u, [['item_id' => $item->id, 'quantity' => 15]]);
            $this->fail('oversell accepted');
        } catch (ValidationException) {
        }
        $this->assertSame(10, $p->fresh()->stock);

        app(SalesService::class)->dispatch($so, $u, [['item_id' => $item->id, 'quantity' => 10]]);
        $this->assertSame('partial', $so->fresh()->status);
        $this->assertSame(0, $p->fresh()->stock);
    }

    public function test_stocktake_posts_variances(): void
    {
        $wh = Warehouse::create(['code' => 'A', 'name' => 'A', 'is_default' => true]);
        $p = $this->product();
        $u = $this->user();
        app(StockService::class)->move($p, $u, 'in', 10, null, null, ['warehouse' => $wh]);

        $svc = app(StocktakeService::class);
        $take = $svc->start($wh->id, $u);
        $take->items->first()->update(['counted_quantity' => 7]);
        $svc->complete($take->fresh(), $u);

        $this->assertSame(7, $p->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['reason' => 'stocktake', 'type' => 'out', 'quantity' => 3]);
        $this->assertSame('completed', $take->fresh()->status);
    }

    public function test_low_stock_notification_is_sent_once_when_crossing_the_threshold(): void
    {
        Notification::fake();
        $admin = $this->user();
        $p = $this->product(['stock' => 8, 'reorder_level' => 5]);
        $s = app(StockService::class);

        $s->move($p, $admin, 'out', 2); // 6, still above
        Notification::assertNothingSent();
        $s->move($p, $admin, 'out', 2); // 4, crossed
        $s->move($p, $admin, 'out', 1); // 3, already low
        Notification::assertSentToTimes($admin, LowStockNotification::class, 1);
    }

    public function test_reorder_suggestions_count_goods_on_order(): void
    {
        $wh = Warehouse::default();
        $p = $this->product(['stock' => 2, 'reorder_level' => 5, 'reorder_quantity' => 20, 'supplier_id' => Supplier::create(['name' => 'S'])->id]);
        $this->assertSame(18, app(ReorderService::class)->suggestions()->first()['suggested']);

        $po = PurchaseOrder::create(['number' => 'PO-3', 'supplier_id' => $p->supplier_id, 'warehouse_id' => $wh->id, 'user_id' => $this->user()->id, 'status' => 'ordered']);
        $po->items()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_cost' => 1]);
        $this->assertSame(8, app(ReorderService::class)->suggestions()->first()['suggested']);

        $drafts = app(ReorderService::class)->createDrafts($this->user());
        $this->assertCount(1, $drafts);
        $this->assertSame('draft', $drafts->first()->status);
    }

    public function test_barcode_lookup_finds_by_barcode_or_sku(): void
    {
        $p = $this->product(['sku' => 'ABC-1', 'barcode' => '6221234567890']);
        $this->assertTrue(Product::findByCode('6221234567890')->is($p));
        $this->assertTrue(Product::findByCode(' ABC-1 ')->is($p));
        $this->assertNull(Product::findByCode('nope'));
    }

    public function test_movement_page_records_stock_by_scanned_code(): void
    {
        $p = $this->product(['sku' => 'SC-1', 'barcode' => '111222333']);

        Livewire::actingAs($this->user())->test(MovementsIndex::class)
            ->set('code', '111222333')->call('lookupCode')
            ->assertSet('product_id', $p->id)
            ->set('quantity', '9')->set('type', 'in')->call('save');

        $this->assertSame(9, $p->fresh()->stock);
    }

    public function test_activity_log_records_changes_but_not_stock_noise(): void
    {
        $u = $this->user();
        $this->actingAs($u);
        $p = $this->product(['name' => 'Logged']);
        $p->update(['name' => 'Renamed']);
        $p->update(['stock' => 5]);

        $this->assertDatabaseHas('activity_logs', ['event' => 'created', 'subject_id' => $p->id, 'user_id' => $u->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'updated', 'subject_id' => $p->id]);
        $this->assertSame(1, \App\Models\ActivityLog::where('event', 'updated')->where('subject_id', $p->id)->count());
    }

    public function test_warehouse_with_stock_cannot_be_deleted(): void
    {
        $this->actingAs($this->user());
        $default = Warehouse::default();
        $other = Warehouse::create(['code' => 'X', 'name' => 'X']);
        $p = $this->product();
        app(StockService::class)->move($p, auth()->user(), 'in', 3, null, null, ['warehouse' => $other]);

        Livewire::test(Warehouses::class)->call('delete', $other->id)->call('delete', $default->id);

        $this->assertDatabaseHas('warehouses', ['id' => $other->id]);
        $this->assertDatabaseHas('warehouses', ['id' => $default->id]);
    }

    public function test_reports_export_csv_and_pdf(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->first();

        $product = \App\Models\Product::whereHas('stockLevels')->orderBy('sku')->firstOrFail();

        $csv = $this->actingAs($admin)->get('/reports/valuation/export/csv');
        $csv->assertOk();
        $this->assertStringContainsString($product->sku, $csv->streamedContent());

        foreach (['en', 'ar'] as $locale) {
            $admin->update(['locale' => $locale]);
            $pdf = $this->actingAs($admin->fresh())->get('/reports/movements/export/pdf');
            $pdf->assertOk();
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
        }
    }

    public function test_language_switch_sets_rtl(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/locale/ar')->assertRedirect();
        $this->actingAs($user->fresh())->get('/dashboard')->assertSee('dir="rtl"', false)->assertSee('لوحة التحكم');
    }

    public function test_expiry_command_notifies_managers(): void
    {
        Notification::fake();
        $admin = $this->user();
        $wh = Warehouse::default();
        $p = $this->product(['track_batches' => true, 'has_expiry' => true]);
        $s = app(StockService::class);
        $s->move($p, $admin, 'in', 5, null, null, ['warehouse' => $wh, 'batch_id' => $s->batch($p, 'L1', today()->addDays(3)->toDateString())->id]);

        $this->artisan('warehouse:check-expiry')->assertSuccessful();
        Notification::assertSentTo($admin, \App\Notifications\ExpiryNotification::class);
    }
}
