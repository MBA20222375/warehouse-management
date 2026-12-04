<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render()
    {
        $inStock = fn ($q) => $q->whereIn('id', StockLevel::where('quantity', '>', 0)->select('batch_id'));

        $daily = StockMovement::where('created_at', '>=', today()->subDays(13))
            ->selectRaw('date(created_at) as d, type, SUM(quantity) as q')->groupBy('d', 'type')->get();
        $days = collect(range(13, 0))->map(fn ($i) => today()->subDays($i)->format('Y-m-d'));
        $chart = $days->map(fn ($d) => [
            'day' => substr($d, 5),
            'in' => (int) $daily->where('d', $d)->where('type', 'in')->sum('q'),
            'out' => (int) $daily->where('d', $d)->where('type', 'out')->sum('q'),
        ]);

        return view('livewire.dashboard', [
            'productsCount' => Product::count(),
            'warehousesCount' => Warehouse::where('is_active', true)->count(),
            'stockValue' => Product::select(DB::raw('COALESCE(SUM(stock * cost), 0) as v'))->value('v'),
            'lowStock' => Product::lowStock()->with('category')->orderBy('stock')->take(6)->get(),
            'lowStockCount' => Product::lowStock()->count(),
            'expiringCount' => $inStock(Batch::whereNotNull('expires_at')->whereBetween('expires_at', [today(), today()->addDays(30)]))->count(),
            'expiredCount' => $inStock(Batch::whereNotNull('expires_at')->where('expires_at', '<', today()))->count(),
            'openPurchases' => PurchaseOrder::whereIn('status', ['ordered', 'partial'])->count(),
            'openSales' => SalesOrder::whereIn('status', ['confirmed', 'partial'])->count(),
            'recentMovements' => StockMovement::with(['product', 'user', 'warehouse'])->latest()->latest('id')->take(7)->get(),
            'warehouses' => Warehouse::where('is_active', true)->get()->map(fn ($w) => [
                'name' => $w->name, 'units' => (int) $w->stockLevels()->sum('quantity'),
            ]),
            'chart' => $chart,
            'chartMax' => max(1, $chart->max(fn ($c) => max($c['in'], $c['out']))),
        ]);
    }
}
