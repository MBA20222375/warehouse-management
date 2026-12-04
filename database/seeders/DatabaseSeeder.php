<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $staff = User::factory()->create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);

        $categories = collect(['Electronics', 'Office Supplies', 'Food & Beverage', 'Cleaning', 'Tools'])
            ->map(fn ($name) => Category::create(['name' => $name, 'description' => $name.' category']));

        $suppliers = collect([
            ['name' => 'Cairo Trade Co.', 'contact_name' => 'Ahmed Samy', 'phone' => '01000000001', 'email' => 'sales@cairotrade.example', 'address' => 'Nasr City, Cairo'],
            ['name' => 'Delta Supplies', 'contact_name' => 'Mona Adel', 'phone' => '01000000002', 'email' => 'info@delta.example', 'address' => 'Alexandria'],
            ['name' => 'Nile Distribution', 'contact_name' => 'Omar Fathy', 'phone' => '01000000003', 'email' => 'orders@nile.example', 'address' => 'Giza'],
        ])->map(fn ($s) => Supplier::create($s));

        $products = [
            ['EL-001', 'Wireless Mouse', 0, 120, 220, 45, 10],
            ['EL-002', 'USB-C Cable 1m', 0, 30, 60, 200, 30],
            ['EL-003', '27" Monitor', 0, 2500, 3200, 12, 3],
            ['OF-001', 'A4 Paper (500 sheets)', 1, 90, 130, 80, 20],
            ['OF-002', 'Ballpoint Pen (box of 50)', 1, 45, 75, 60, 15],
            ['FB-001', 'Mineral Water 500ml (pack)', 2, 35, 50, 150, 40],
            ['FB-002', 'Instant Coffee 200g', 2, 85, 120, 8, 10],
            ['CL-001', 'Floor Cleaner 1L', 3, 40, 65, 5, 12],
            ['TL-001', 'Screwdriver Set', 4, 150, 240, 25, 5],
            ['TL-002', 'Measuring Tape 5m', 4, 55, 90, 30, 8],
        ];

        foreach ($products as [$sku, $name, $catIdx, $cost, $price, $stock, $reorder]) {
            $product = Product::create([
                'sku' => $sku,
                'name' => $name,
                'category_id' => $categories[$catIdx]->id,
                'supplier_id' => $suppliers->random()->id,
                'unit' => 'piece',
                'cost' => $cost,
                'price' => $price,
                'stock' => $stock,
                'reorder_level' => $reorder,
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $admin->id,
                'type' => 'in',
                'quantity' => $stock + 10,
                'stock_after' => $stock + 10,
                'reference' => 'OPENING',
                'notes' => 'Opening stock',
                'created_at' => now()->subDays(rand(5, 20)),
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $staff->id,
                'type' => 'out',
                'quantity' => 10,
                'stock_after' => $stock,
                'reference' => 'SALE-'.rand(100, 999),
                'created_at' => now()->subDays(rand(0, 4)),
            ]);
        }
    }
}
