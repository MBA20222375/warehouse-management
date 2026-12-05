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
use App\Support\Charts;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    private function pct(float $now, float $then): ?int
    {
        return $then > 0 ? (int) round(($now - $then) / $then * 100) : null;
    }

    public function render()
    {
        $inStock = fn ($q) => $q->whereIn('id', StockLevel::where('quantity', '>', 0)->select('batch_id'));

        // Movement per month for the last 6 months.
        $months = collect(range(5, 0))->map(fn ($i) => today()->startOfMonth()->subMonths($i));
        $flow = $months->map(fn ($m) => [
            'label' => $m->translatedFormat('M'),
            'in' => (int) StockMovement::where('type', 'in')->whereBetween('created_at', [$m, $m->copy()->endOfMonth()])->sum('quantity'),
            'out' => (int) StockMovement::where('type', 'out')->whereBetween('created_at', [$m, $m->copy()->endOfMonth()])->sum('quantity'),
        ]);

        // Stock by category: top four plus "other".
        $byCategory = Product::join('categories', 'categories.id', '=', 'products.category_id')
            ->groupBy('categories.name')->select('categories.name', DB::raw('SUM(products.stock) as units'))
            ->orderByDesc('units')->get();
        $top = $byCategory->take(4)->map(fn ($r) => ['label' => $r->name, 'value' => (int) $r->units]);
        $rest = (int) $byCategory->slice(4)->sum('units');
        $segments = $rest > 0 ? $top->push(['label' => __('Other'), 'value' => $rest]) : $top;
        $segments = $segments->values()->map(fn ($s, $i) => $s + ['color' => Charts::COLORS[$i % 7]])->all();

        $productsNow = Product::count();
        $productsBefore = Product::where('created_at', '<', today()->startOfMonth())->count();
        $netThisMonth = (int) StockMovement::where('created_at', '>=', today()->startOfMonth())->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN quantity ELSE -quantity END), 0) as n")->value('n');
        $unitsNow = (int) Product::sum('stock');
        $stockValue = (float) Product::select(DB::raw('COALESCE(SUM(stock * cost), 0) as v'))->value('v');

        return view('livewire.dashboard', [
            'user' => auth()->user(),
            'productsCount' => $productsNow,
            'productsTrend' => $this->pct($productsNow, $productsBefore),
            'unitsTotal' => $unitsNow,
            'unitsTrend' => $this->pct($unitsNow, $unitsNow - $netThisMonth),
            'stockValue' => $stockValue,
            'valueTrend' => $this->pct($unitsNow, $unitsNow - $netThisMonth),
            'lowStock' => Product::lowStock()->with('category')->orderBy('stock')->take(4)->get(),
            'lowStockCount' => Product::lowStock()->count(),
            'expiringCount' => $inStock(Batch::whereNotNull('expires_at')->whereBetween('expires_at', [today(), today()->addDays(30)]))->count(),
            'expiredCount' => $inStock(Batch::whereNotNull('expires_at')->where('expires_at', '<', today()))->count(),
            'recentPurchases' => PurchaseOrder::with(['supplier', 'items'])->latest()->latest('id')->take(5)->get(),
            'recentSales' => SalesOrder::with(['customer', 'items'])->latest()->latest('id')->take(5)->get(),
            'flow' => $flow,
            'segments' => $segments,
            'segmentsTotal' => array_sum(array_column($segments, 'value')),
        ]);
    }
}
