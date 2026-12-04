<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DocumentNumber;
use App\Services\PurchaseService;
use App\Services\SalesService;
use App\Services\StockService;
use App\Services\StocktakeService;
use App\Services\TransferService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $stock = app(StockService::class);

        // Users: one per role. Password for all is "password".
        $users = [];
        foreach ([['Admin', 'admin@example.com', 'admin'], ['Mona Manager', 'manager@example.com', 'manager'],
            ['Karim Storekeeper', 'storekeeper@example.com', 'storekeeper'], ['Vera Viewer', 'viewer@example.com', 'viewer']] as [$n, $e, $r]) {
            $users[$r] = User::factory()->create(['name' => $n, 'email' => $e, 'password' => bcrypt('password'), 'role' => $r]);
        }
        $admin = $users['admin'];
        auth()->login($admin); // so the activity log records who seeded

        // Warehouses and bins
        $main = Warehouse::create(['code' => 'CAI', 'name' => 'Cairo Main Warehouse', 'address' => 'Nasr City, Cairo', 'is_default' => true]);
        $alex = Warehouse::create(['code' => 'ALX', 'name' => 'Alexandria Warehouse', 'address' => 'Borg El Arab, Alexandria']);
        $cold = Warehouse::create(['code' => 'COLD', 'name' => 'Cold Storage', 'address' => '10th of Ramadan City']);
        $bins = [];
        foreach ([$main, $alex, $cold] as $w) {
            foreach (['A-01', 'A-02', 'B-01', 'B-02'] as $code) {
                $bins[$w->id][] = Location::create(['warehouse_id' => $w->id, 'code' => $code, 'description' => 'Aisle '.$code[0]]);
            }
        }

        // Units
        $piece = Unit::create(['name' => 'Piece', 'symbol' => 'pc']);
        $box = Unit::create(['name' => 'Box of 12', 'symbol' => 'box12', 'base_unit_id' => $piece->id, 'factor' => 12]);
        $carton = Unit::create(['name' => 'Carton of 48', 'symbol' => 'ctn48', 'base_unit_id' => $piece->id, 'factor' => 48]);
        $kg = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $cats = collect(['Electronics', 'Office Supplies', 'Food & Beverage', 'Cleaning', 'Tools', 'Pharmacy'])
            ->map(fn ($n) => Category::create(['name' => $n, 'description' => $n.' category']));

        $suppliers = collect([
            ['Cairo Trade Co.', 'Ahmed Samy', '01000000001', 'sales@cairotrade.example', 'Nasr City, Cairo'],
            ['Delta Supplies', 'Mona Adel', '01000000002', 'info@delta.example', 'Alexandria'],
            ['Nile Distribution', 'Omar Fathy', '01000000003', 'orders@nile.example', 'Giza'],
        ])->map(fn ($s) => Supplier::create(array_combine(['name', 'contact_name', 'phone', 'email', 'address'], $s)));

        $customers = collect([
            ['Al Amal Supermarket', '01100000001', 'Maadi, Cairo'], ['Horus Pharmacy', '01100000002', 'Zamalek, Cairo'],
            ['Sidi Gaber Office Mart', '01100000003', 'Alexandria'], ['Delta Hardware', '01100000004', 'Mansoura'],
        ])->map(fn ($c) => Customer::create(['name' => $c[0], 'phone' => $c[1], 'address' => $c[2], 'email' => str($c[0])->slug().'@example.com']));

        // sku, name, cat, cost, price, qty, reorder, reorder_qty, unit, batch?, expiry?
        $rows = [
            ['EL-001', 'Wireless Mouse', 0, 120, 220, 45, 10, 60, $piece],
            ['EL-002', 'USB-C Cable 1m', 0, 30, 60, 200, 30, 300, $piece],
            ['EL-003', '27" Monitor', 0, 2500, 3200, 12, 3, 20, $piece],
            ['EL-004', 'Mechanical Keyboard', 0, 450, 700, 4, 8, 30, $piece],
            ['OF-001', 'A4 Paper (500 sheets)', 1, 90, 130, 80, 20, 150, $box],
            ['OF-002', 'Ballpoint Pen (box of 50)', 1, 45, 75, 60, 15, 100, $piece],
            ['OF-003', 'Stapler', 1, 35, 60, 18, 5, 40, $piece],
            ['FB-001', 'Mineral Water 500ml (pack)', 2, 35, 50, 150, 40, 300, $carton, true, true],
            ['FB-002', 'Instant Coffee 200g', 2, 85, 120, 8, 10, 60, $piece, true, true],
            ['FB-003', 'Fresh Milk 1L', 2, 28, 38, 90, 30, 150, $piece, true, true],
            ['FB-004', 'Sugar 1kg', 2, 22, 30, 120, 40, 200, $kg],
            ['CL-001', 'Floor Cleaner 1L', 3, 40, 65, 5, 12, 60, $piece],
            ['CL-002', 'Dish Soap 750ml', 3, 25, 42, 70, 20, 100, $piece],
            ['TL-001', 'Screwdriver Set', 4, 150, 240, 25, 5, 40, $piece],
            ['TL-002', 'Measuring Tape 5m', 4, 55, 90, 30, 8, 50, $piece],
            ['PH-001', 'Paracetamol 500mg (strip)', 5, 12, 20, 300, 80, 500, $piece, true, true],
            ['PH-002', 'Vitamin C Tablets', 5, 40, 65, 15, 20, 120, $piece, true, true],
            ['PH-003', 'Hand Sanitizer 100ml', 5, 18, 30, 6, 25, 150, $piece, true, true],
        ];

        $products = [];
        foreach ($rows as $i => $r) {
            [$sku, $name, $cat, $cost, $price, $qty, $reorder, $rq, $unit] = $r;
            $tracked = $r[9] ?? false;
            $p = Product::create([
                'sku' => $sku, 'barcode' => '62'.str_pad((string) (1000000 + $i * 37), 10, '0', STR_PAD_LEFT), 'name' => $name,
                'category_id' => $cats[$cat]->id, 'supplier_id' => $suppliers[$i % 3]->id,
                'unit' => $unit->symbol, 'unit_id' => $unit->id, 'cost' => $cost, 'price' => $price, 'stock' => 0,
                'reorder_level' => $reorder, 'reorder_quantity' => $rq,
                'track_batches' => $tracked, 'has_expiry' => $r[10] ?? false,
            ]);
            $products[$sku] = $p;

            if (! $tracked) {
                $stock->move($p, $admin, 'in', $qty + 10, 'OPENING', 'Opening stock', ['warehouse' => $i % 4 === 3 ? $alex : $main, 'location_id' => $bins[$i % 4 === 3 ? $alex->id : $main->id][$i % 4]->id, 'reason' => 'opening']);
            } else {
                // Two batches with different expiry dates, so FEFO is visible
                $wh = $p->category_id === $cats[5]->id ? $main : $cold;
                $stock->move($p, $admin, 'in', intdiv($qty * 6, 10) + 5, 'OPENING', 'Opening stock', ['warehouse' => $wh, 'batch_id' => $stock->batch($p, 'LOT-A'.$i, today()->addDays(8 + $i)->toDateString())->id, 'reason' => 'opening']);
                $stock->move($p, $admin, 'in', intdiv($qty * 4, 10) + 5, 'OPENING', 'Opening stock', ['warehouse' => $wh, 'batch_id' => $stock->batch($p, 'LOT-B'.$i, today()->addDays(120 + $i * 5)->toDateString())->id, 'reason' => 'opening']);
            }
        }
        // One batch that is already expired, to show the alert
        $stock->move($products['PH-003'], $admin, 'in', 5, 'OPENING', 'Old lot', ['warehouse' => $main, 'batch_id' => $stock->batch($products['PH-003'], 'LOT-OLD', today()->subDays(12)->toDateString())->id, 'reason' => 'opening']);

        // Purchasing: a received PO, a partially received PO, a draft
        $po = fn ($supplier, $status, array $lines) => tap(PurchaseOrder::create([
            'number' => DocumentNumber::next('PO', PurchaseOrder::class), 'supplier_id' => $supplier->id, 'warehouse_id' => ($wh ?? $main)->id,
            'user_id' => $users['manager']->id, 'status' => $status, 'expected_at' => today()->addDays(5),
        ]), fn ($o) => collect($lines)->each(fn ($l) => $o->items()->create(['product_id' => $products[$l[0]]->id, 'quantity' => $l[1], 'unit_cost' => $products[$l[0]]->cost])));

        $p1 = $po($suppliers[0], 'ordered', [['EL-001', 50], ['EL-004', 30]]);
        app(PurchaseService::class)->receive($p1, $users['storekeeper'], [['item_id' => $p1->items[0]->id, 'quantity' => 50], ['item_id' => $p1->items[1]->id, 'quantity' => 30]]);
        $p2 = $po($suppliers[1], 'ordered', [['OF-003', 40], ['CL-001', 60]]);
        app(PurchaseService::class)->receive($p2, $users['storekeeper'], [['item_id' => $p2->items[0]->id, 'quantity' => 15]]);
        $po($suppliers[2], 'ordered', [['FB-002', 60]]);
        $po($suppliers[1], 'draft', [['CL-002', 100], ['TL-002', 20]]);

        // Sales: dispatched, partially dispatched, confirmed, draft
        $so = fn ($customer, $status, array $lines, $wh = null) => tap(SalesOrder::create([
            'number' => DocumentNumber::next('SO', SalesOrder::class), 'customer_id' => $customer->id, 'warehouse_id' => ($wh ?? $main)->id,
            'user_id' => $users['manager']->id, 'status' => $status,
        ]), fn ($o) => collect($lines)->each(fn ($l) => $o->items()->create(['product_id' => $products[$l[0]]->id, 'quantity' => $l[1], 'unit_price' => $products[$l[0]]->price])));

        $s1 = $so($customers[0], 'confirmed', [['FB-001', 20], ['FB-003', 30]], $cold);
        app(SalesService::class)->dispatch($s1, $users['storekeeper'], $s1->items->map(fn ($i) => ['item_id' => $i->id, 'quantity' => $i->quantity])->all());
        $s2 = $so($customers[1], 'confirmed', [['PH-001', 100], ['PH-002', 10]]);
        app(SalesService::class)->dispatch($s2, $users['storekeeper'], [['item_id' => $s2->items[0]->id, 'quantity' => 60]]);
        $so($customers[2], 'confirmed', [['OF-001', 10], ['OF-002', 12]]);
        $so($customers[3], 'draft', [['TL-001', 5]]);

        // Transfer between warehouses and an adjustment
        app(TransferService::class)->transfer($main->id, $alex->id, $users['storekeeper'], [['product_id' => $products['EL-002']->id, 'quantity' => 40], ['product_id' => $products['PH-001']->id, 'quantity' => 50]], 'Rebalance Alexandria stock');
        $stock->move($products['CL-002'], $users['storekeeper'], 'out', 3, 'ADJ-DAMAGED', 'Dropped pallet', ['warehouse' => $main, 'reason' => 'adjustment']);

        // A finished stocktake with variance, and one open count
        $svc = app(StocktakeService::class);
        $done = $svc->start($main->id, $users['storekeeper'], $cats[1]->id, 'Monthly count: office supplies');
        $done->items->each(fn ($i, $k) => $i->update(['counted_quantity' => $i->expected_quantity - ($k === 0 ? 2 : 0)]));
        $svc->complete($done->fresh(), $users['storekeeper']);
        $svc->start($alex->id, $users['storekeeper'], null, 'Alexandria cycle count');

        // Spread history over the last two weeks so charts and reports look real
        StockMovement::all()->each(fn ($m) => $m->forceFill(['created_at' => now()->subDays(rand(0, 13))->subMinutes(rand(0, 900))])->saveQuietly());

        auth()->logout();
    }
}
