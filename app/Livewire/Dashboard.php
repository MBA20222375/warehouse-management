<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.dashboard', [
            'productsCount' => Product::count(),
            'categoriesCount' => Category::count(),
            'suppliersCount' => Supplier::count(),
            'stockValue' => Product::select(DB::raw('COALESCE(SUM(stock * cost), 0) as v'))->value('v'),
            'lowStock' => Product::lowStock()->with('category')->orderBy('stock')->take(8)->get(),
            'lowStockCount' => Product::lowStock()->count(),
            'recentMovements' => StockMovement::with(['product', 'user'])->latest()->take(8)->get(),
            'movesIn' => StockMovement::where('type', 'in')->where('created_at', '>=', now()->subDays(30))->sum('quantity'),
            'movesOut' => StockMovement::where('type', 'out')->where('created_at', '>=', now()->subDays(30))->sum('quantity'),
        ]);
    }
}
