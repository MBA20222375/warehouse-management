<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DocumentNumber;
use App\Services\PurchaseService;
use App\Services\ReturnService;
use App\Services\SalesService;
use App\Services\StockService;
use App\Services\StocktakeService;
use App\Services\TransferService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // The demo password comes from DEMO_SEED_PASSWORD. Without it, or with one
        // shorter than 12 characters, every account gets a random password, so this
        // public repo never ships a working credential.
        $demoPassword = (string) env('DEMO_SEED_PASSWORD', '');
        if ($demoPassword !== '' && strlen($demoPassword) < 12) {
            $this->command?->warn('DEMO_SEED_PASSWORD is shorter than 12 characters, so the demo accounts keep random passwords.');
            $demoPassword = '';
        }

        // Seeding a second time would duplicate every order, so an existing database
        // only gets the admin login re-synced with DEMO_SEED_PASSWORD.
        if (User::exists()) {
            if ($demoPassword !== '') {
                User::where('email', 'admin@example.com')->first()?->forceFill(['password' => $demoPassword])->save();
            }

            return;
        }

        $stock = app(StockService::class);

        mt_srand(2026);
        $ar = app()->getLocale() === 'ar';
        $t = fn (string $en, string $arabic) => $ar ? $arabic : $en;

        // Users: the first four are the demo logins, the rest fill the users page.
        $password = fn () => $demoPassword !== '' ? $demoPassword : Str::random(40);

        $users = [];
        foreach ([[$t('Admin', 'أحمد محمد'), 'admin@example.com', 'admin'], [$t('Mona Manager', 'منى عادل'), 'manager@example.com', 'manager'],
            [$t('Karim Storekeeper', 'كريم حسن'), 'storekeeper@example.com', 'storekeeper'], [$t('Vera Viewer', 'فيرا سمير'), 'viewer@example.com', 'viewer']] as [$n, $e, $r]) {
            $users[$r] = User::factory()->create(['name' => $n, 'email' => $e, 'password' => $password(), 'role' => $r, 'last_login_at' => now()->subHours(rand(1, 30))]);
        }
        foreach ([['Sara Ahmed', 'سارة أحمد', 'manager', true], ['Omar Mostafa', 'عمر مصطفى', 'storekeeper', true], ['Yaser Khaled', 'ياسر خالد', 'storekeeper', true],
            ['Maha Ibrahim', 'مها إبراهيم', 'viewer', false], ['Yousef Nasser', 'يوسف ناصر', 'storekeeper', true], ['Norhan Hassan', 'نورهان حسن', 'viewer', true]] as $i => [$en, $arn, $role, $active]) {
            User::factory()->create(['name' => $t($en, $arn), 'email' => str($en)->slug().'@example.com', 'password' => $password(), 'role' => $role, 'is_active' => $active, 'last_login_at' => now()->subDays($i + 1)->subMinutes(rand(0, 600))]);
        }
        $admin = $users['admin'];
        auth()->login($admin); // so the activity log records who seeded

        // Company settings
        Setting::put('company.name', $t('Al Mustaqbal Trading Co.', 'شركة المستقبل التجارية'));
        Setting::put('company.short_name', 'SMC');
        Setting::put('company.tax_number', '300123456700003');
        Setting::put('company.commercial_register', '1010234567');
        Setting::put('company.phone', '01012345678');
        Setting::put('company.email', 'info@almustakbal.example');
        Setting::put('company.address', $t('Nasr City, Cairo, Egypt', 'مدينة نصر - القاهرة - مصر'));
        Setting::put('currency.symbol', $t('EGP', 'ج.م'));

        // Warehouses and bins
        $main = Warehouse::create(['code' => 'CAI', 'name' => $t('Cairo Main Warehouse', 'المستودع الرئيسي - القاهرة'), 'address' => $t('Nasr City, Cairo', 'مدينة نصر، القاهرة'), 'is_default' => true]);
        $alex = Warehouse::create(['code' => 'ALX', 'name' => $t('Alexandria Warehouse', 'مستودع الإسكندرية'), 'address' => $t('Borg El Arab, Alexandria', 'برج العرب، الإسكندرية')]);
        $cold = Warehouse::create(['code' => 'COLD', 'name' => $t('Cold Storage', 'مستودع التبريد'), 'address' => $t('10th of Ramadan City', 'العاشر من رمضان')]);
        $bins = [];
        foreach ([$main, $alex, $cold] as $w) {
            foreach (['A-01', 'A-02', 'B-01', 'B-02'] as $code) {
                $bins[$w->id][] = Location::create(['warehouse_id' => $w->id, 'code' => $code, 'description' => $t('Aisle ', 'ممر ').$code[0]]);
            }
        }

        // Units
        $piece = Unit::create(['name' => $t('Piece', 'قطعة'), 'symbol' => 'pc']);
        $box = Unit::create(['name' => $t('Box of 12', 'علبة 12'), 'symbol' => 'box12', 'base_unit_id' => $piece->id, 'factor' => 12]);
        $carton = Unit::create(['name' => $t('Carton of 48', 'كرتونة 48'), 'symbol' => 'ctn48', 'base_unit_id' => $piece->id, 'factor' => 48]);
        $kg = Unit::create(['name' => $t('Kilogram', 'كيلوجرام'), 'symbol' => 'kg']);

        $cats = collect([['Electronics', 'إلكترونيات'], ['Office Supplies', 'مستلزمات مكتبية'], ['Food & Beverage', 'أغذية ومشروبات'], ['Cleaning', 'مواد تنظيف'], ['Tools', 'أدوات وعدد'], ['Pharmacy', 'صيدلية ومستحضرات'], ['Home Appliances', 'أجهزة منزلية'], ['Stationery', 'قرطاسية']])
            ->map(fn ($n, $i) => Category::create(['name' => $t($n[0], $n[1]), 'description' => $t($n[0].' category', 'قسم '.$n[1]), 'is_active' => $i !== 7]));

        $suppliers = collect([
            ['Cairo Trade Co.', 'شركة القاهرة للتجارة', 'Ahmed Samy', '01000000001', 'sales@cairotrade.example', 'Cairo', 'القاهرة'],
            ['Delta Supplies', 'دلتا للتوريدات', 'Mona Adel', '01000000002', 'info@delta.example', 'Alexandria', 'الإسكندرية'],
            ['Nile Distribution', 'النيل للتوزيع', 'Omar Fathy', '01000000003', 'orders@nile.example', 'Giza', 'الجيزة'],
            ['Al Safwa Imports', 'الصفوة للاستيراد', 'Hany Salah', '01000000004', 'imports@safwa.example', 'Tanta', 'طنطا'],
            ['Al Aman Supplies', 'الأمان للتوريدات', 'Walid Badr', '01000000005', 'info@aman.example', 'Mansoura', 'المنصورة'],
            ['Golden Supplier', 'المورد الذهبي', 'Sherif Nabil', '01000000006', 'gold@supplier.example', 'Cairo', 'القاهرة'],
        ])->map(fn ($s) => Supplier::create(['name' => $t($s[0], $s[1]), 'contact_name' => $s[2], 'phone' => $s[3], 'email' => $s[4], 'address' => $t($s[5], $s[6]), 'city' => $t($s[5], $s[6]), 'is_active' => $s[0] !== 'Golden Supplier']));

        $customers = collect([
            ['Al Noor General Trading', 'شركة النور للتجارة العامة', '01012345678', 'Cairo', 'القاهرة', 'company', 'ahmed.samy@email.com'],
            ['Bader Group', 'مجموعة بدر العالمية', '01123456789', 'Giza', 'الجيزة', 'company', 'info@badergroup.com'],
            ['Al Mustaqbal Institution', 'مؤسسة المستقبل', '01234567890', 'Alexandria', 'الإسكندرية', 'institution', 'sales@future.com'],
            ['Al Najma Trading', 'شركة النجمة التجارية', '01098765432', 'Cairo', 'القاهرة', 'company', 'mahmoud@star.com'],
            ['Delta Institution', 'مؤسسة دلتا', '01111222333', 'Tanta', 'طنطا', 'institution', 'omar@delta.com'],
            ['Mohamed Ali Hassan', 'محمد علي حسن', '01011112222', 'Mansoura', 'المنصورة', 'individual', 'info@alamal.com'],
            ['Eagle Supplies', 'شركة إيجل للتوريدات', '01122334455', 'Sharqia', 'الشرقية', 'company', 'orders@eagle.com'],
            ['Mostafa Abdel Aal', 'مصطفى عبد العال', '01022223333', 'Assiut', 'أسيوط', 'individual', 'mostafa@delta.com'],
        ])->map(fn ($c, $i) => Customer::create(['name' => $t($c[0], $c[1]), 'phone' => $c[2], 'address' => $t($c[3], $c[4]), 'city' => $t($c[3], $c[4]), 'type' => $c[5], 'email' => $c[6], 'is_active' => ! in_array($i, [3, 7], true)]));

        // sku, name (en, ar), cat, cost, price, qty, reorder, reorder_qty, unit, batch?, expiry?
        $rows = [
            ['EL-001', ['Wireless Mouse', 'ماوس لاسلكي'], 0, 120, 220, 45, 10, 60, $piece],
            ['EL-002', ['USB-C Cable 1m', 'كابل USB-C متر'], 0, 30, 60, 200, 30, 300, $piece],
            ['EL-003', ['27" Monitor', 'شاشة 27 بوصة'], 0, 2500, 3200, 12, 3, 20, $piece],
            ['EL-004', ['Mechanical Keyboard', 'كيبورد ميكانيكي'], 0, 450, 700, 4, 8, 30, $piece],
            ['EL-005', ['HDMI Cable 2m', 'كابل HDMI مترين'], 0, 40, 85, 2, 10, 80, $piece],
            ['OF-001', ['A4 Paper (500 sheets)', 'ورق A4 (500 ورقة)'], 1, 90, 130, 80, 20, 150, $box],
            ['OF-002', ['Ballpoint Pen (box of 50)', 'أقلام حبر (علبة 50)'], 1, 45, 75, 60, 15, 100, $piece],
            ['OF-003', ['Stapler', 'دباسة'], 1, 35, 60, 18, 5, 40, $piece],
            ['AP-001', ['Washing Machine 7kg', 'غسالة أتوماتيك 7 كجم'], 6, 9500, 10500, 14, 4, 10, $piece],
            ['AP-002', ['Refrigerator 14ft', 'ثلاجة بابين 14 قدم'], 6, 5800, 6240, 9, 3, 8, $piece],
            ['AP-003', ['Ceiling Fan 56"', 'مروحة سقف 56 بوصة'], 6, 1500, 2000, 22, 5, 20, $piece],
            ['AP-004', ['Microwave 20L', 'ميكروويف 20 لتر'], 6, 1350, 1650, 17, 4, 15, $piece],
            ['AP-005', ['Electric Water Heater 50L', 'سخان مياه كهرباء 50 لتر'], 6, 1800, 2400, 10, 3, 12, $piece],
            ['FB-001', ['Mineral Water 500ml (pack)', 'مياه معدنية 500مل (عبوة)'], 2, 35, 50, 150, 40, 300, $carton, true, true],
            ['FB-002', ['Instant Coffee 200g', 'قهوة سريعة التحضير 200 جم'], 2, 85, 120, 8, 10, 60, $piece, true, true],
            ['FB-003', ['Fresh Milk 1L', 'لبن طازج 1 لتر'], 2, 28, 38, 90, 30, 150, $piece, true, true],
            ['FB-004', ['Sugar 1kg', 'سكر 1 كجم'], 2, 22, 30, 120, 40, 200, $kg],
            ['CL-001', ['Floor Cleaner 1L', 'منظف أرضيات 1 لتر'], 3, 40, 65, 5, 12, 60, $piece],
            ['CL-002', ['Dish Soap 750ml', 'سائل جلي 750مل'], 3, 25, 42, 70, 20, 100, $piece],
            ['TL-001', ['Screwdriver Set', 'طقم مفكات'], 4, 150, 240, 25, 5, 40, $piece],
            ['TL-002', ['Measuring Tape 5m', 'متر قياس 5 متر'], 4, 55, 90, 30, 8, 50, $piece],
            ['TL-003', ['Electric Drill 650W', 'دريل كهربائي 650 وات'], 4, 700, 850, 20, 5, 25, $piece],
            ['PH-001', ['Paracetamol 500mg (strip)', 'باراسيتامول 500 مجم (شريط)'], 5, 12, 20, 300, 80, 500, $piece, true, true],
            ['PH-002', ['Vitamin C Tablets', 'أقراص فيتامين سي'], 5, 40, 65, 15, 20, 120, $piece, true, true],
            ['PH-003', ['Hand Sanitizer 100ml', 'معقم يدين 100مل'], 5, 18, 30, 6, 25, 150, $piece, true, true],
        ];

        $products = [];
        foreach ($rows as $i => $r) {
            [$sku, $name, $cat, $cost, $price, $qty, $reorder, $rq, $unit] = $r;
            $tracked = $r[9] ?? false;
            $p = Product::create([
                'sku' => $sku, 'barcode' => '62'.str_pad((string) (1000000 + $i * 37), 10, '0', STR_PAD_LEFT), 'name' => $t($name[0], $name[1]),
                'category_id' => $cats[$cat]->id, 'supplier_id' => $suppliers[$i % 6]->id,
                'unit' => $unit->symbol, 'unit_id' => $unit->id, 'cost' => $cost, 'price' => $price, 'stock' => 0,
                'reorder_level' => $reorder, 'reorder_quantity' => $rq,
                'track_batches' => $tracked, 'has_expiry' => $r[10] ?? false,
            ]);
            $products[$sku] = $p;
            $big = $qty > $reorder * 2 ? 3 : 1; // well-stocked items get extra room for the demo sales

            if (! $tracked) {
                $stock->move($p, $admin, 'in', $qty * $big + ($big > 1 ? 10 : 0), 'OPENING', 'Opening stock', ['warehouse' => $i % 4 === 3 ? $alex : $main, 'location_id' => $bins[$i % 4 === 3 ? $alex->id : $main->id][$i % 4]->id, 'reason' => 'opening']);
            } else {
                $wh = $p->category_id === $cats[5]->id ? $main : $cold;
                $stock->move($p, $admin, 'in', intdiv($qty * 6 * $big, 10) + 5, 'OPENING', 'Opening stock', ['warehouse' => $wh, 'batch_id' => $stock->batch($p, 'LOT-A'.$i, today()->addDays(8 + $i)->toDateString())->id, 'reason' => 'opening']);
                $stock->move($p, $admin, 'in', intdiv($qty * 4 * $big, 10) + 5, 'OPENING', 'Opening stock', ['warehouse' => $wh, 'batch_id' => $stock->batch($p, 'LOT-B'.$i, today()->addDays(120 + $i * 5)->toDateString())->id, 'reason' => 'opening']);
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

        // More orders spread over the last six months, so charts, lists and reports look lived in.
        $plain = collect($products)->filter(fn ($p) => ! $p->track_batches && $p->stock > 20)->keys()->values()->all();
        $pick = fn (int $n) => collect($plain)->shuffle()->take($n)->values();
        $recent = [];
        $madePos = [];
        $madeSos = [];
        for ($k = 0; $k < 14; $k++) {
            $lines = $pick(mt_rand(1, 3))->map(fn ($sku) => [$sku, mt_rand(5, 30)])->all();
            $order = $po($suppliers[$k % 6], 'ordered', $lines);
            $outcome = ['received', 'received', 'received', 'partial', 'ordered', 'cancelled'][$k % 6];
            if ($outcome === 'received') {
                app(PurchaseService::class)->receive($order, $users['storekeeper'], $order->items->map(fn ($i) => ['item_id' => $i->id, 'quantity' => $i->quantity])->all());
            } elseif ($outcome === 'partial') {
                app(PurchaseService::class)->receive($order, $users['storekeeper'], [['item_id' => $order->items[0]->id, 'quantity' => max(1, intdiv($order->items[0]->quantity, 2))]]);
            } elseif ($outcome === 'cancelled') {
                $order->update(['status' => 'cancelled']);
            }
            $madePos[] = [$order, $k >= 12 ? mt_rand(0, 4) : mt_rand(5, 170)];
        }
        for ($k = 0; $k < 32; $k++) {
            $lines = $pick(mt_rand(1, 4))->map(fn ($sku) => [$sku, mt_rand(1, 6)])->all();
            $order = $so($customers[$k % 8], 'confirmed', $lines, $main);
            $outcome = ['dispatched', 'dispatched', 'dispatched', 'partial', 'confirmed', 'cancelled', 'dispatched'][$k % 7];
            try {
                if ($outcome === 'dispatched') {
                    app(SalesService::class)->dispatch($order, $users['storekeeper'], $order->items->map(fn ($i) => ['item_id' => $i->id, 'quantity' => $i->quantity])->all());
                } elseif ($outcome === 'partial' && $order->items[0]->quantity > 1) {
                    app(SalesService::class)->dispatch($order, $users['storekeeper'], [['item_id' => $order->items[0]->id, 'quantity' => 1]]);
                } elseif ($outcome === 'cancelled') {
                    $order->update(['status' => 'cancelled']);
                }
            } catch (\Throwable) {
                $order->update(['status' => 'confirmed']);
            }
            $madeSos[] = [$order, $k >= 29 ? mt_rand(0, 4) : mt_rand(3, 170)];
        }
        foreach (array_merge($madePos, $madeSos) as [$order, $days]) {
            $order->forceFill(['created_at' => now()->subDays($days)->subMinutes(mt_rand(0, 600))])->saveQuietly();
        }

        // Returns: a mix of pending, completed and cancelled for both directions.
        $returns = app(ReturnService::class);
        $done = collect($madeSos)->pluck(0)->filter(fn ($o) => in_array($o->fresh()->status, ['dispatched', 'partial'], true))->take(8)->values();
        $got = collect($madePos)->pluck(0)->filter(fn ($o) => in_array($o->fresh()->status, ['received', 'partial'], true))->take(5)->values();
        $reasons = $ar ? ['منتج تالف', 'منتج خاطئ', 'عيب في التصنيع', 'زيادة في الكمية'] : ['Damaged', 'Wrong item', 'Manufacturing defect', 'Excess quantity'];
        foreach ($done as $k => $order) {
            $item = $order->fresh('items')->items->first(fn ($i) => $returns->returnable('sales', $i->id) > 0);
            if (! $item) {
                continue;
            }
            $r = $returns->create($users['manager'], ['type' => 'sales', 'order_id' => $order->id, 'settlement' => $k % 3 === 0 ? 'credit' : 'refund', 'reason' => $reasons[$k % 4], 'returned_at' => today()->subDays(mt_rand(0, 40))->toDateString()], [['item_id' => $item->id, 'quantity' => 1]]);
            match ($k % 4) { 0, 1 => $returns->process($r, $users['manager']), 2 => $returns->cancel($r), default => null };
        }
        foreach ($got as $k => $order) {
            $item = $order->fresh('items')->items->first(fn ($i) => $returns->returnable('purchase', $i->id) > 0 && $i->product->stock > 2);
            if (! $item) {
                continue;
            }
            $r = $returns->create($users['manager'], ['type' => 'purchase', 'order_id' => $order->id, 'settlement' => $k % 2 ? 'credit' : 'refund', 'reason' => $reasons[($k + 1) % 4], 'returned_at' => today()->subDays(mt_rand(0, 40))->toDateString()], [['item_id' => $item->id, 'quantity' => 1]]);
            match ($k % 3) { 0, 1 => $returns->process($r, $users['manager']), default => null };
        }

        // Alerts for the notification center
        \Illuminate\Support\Facades\Artisan::call('warehouse:check-expiry');

        // Spread history over the last six months so charts and reports look real
        $oldest = now()->subDays(175);
        StockMovement::all()->each(function ($m) use ($oldest) {
            $date = $m->reason === 'opening' ? $oldest->copy()->addMinutes(mt_rand(0, 600)) : now()->subDays(mt_rand(0, 170))->subMinutes(mt_rand(0, 900));
            $m->forceFill(['created_at' => $date])->saveQuietly();
        });
        $oldest = null;

        auth()->logout();
    }
}
