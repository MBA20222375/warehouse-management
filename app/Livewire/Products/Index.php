<?php

namespace App\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $lowStockOnly = false;

    public string $category = '';

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('catalog.view'), 403);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('catalog.view'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(Product $product): void
    {
        abort_unless(auth()->user()->can('catalog.manage'), 403);

        if ($product->movements()->exists()) {
            $product->update(['is_active' => false]);
            session()->flash('status', __('This product has stock history, so it was deactivated instead of deleted.'));

            return;
        }

        $product->delete();
        session()->flash('status', __('Product deleted.'));
    }

    public function render()
    {
        $products = Product::query()
            ->with(['category', 'supplier', 'unitOfMeasure'])
            ->search($this->search)
            ->when($this->lowStockOnly, fn ($q) => $q->lowStock())
            ->when($this->category !== '', fn ($q) => $q->where('category_id', $this->category))
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'stats' => [
                'total' => Product::count(),
                'value' => (float) Product::sum(\Illuminate\Support\Facades\DB::raw('stock * cost')),
                'low' => Product::lowStock()->count(),
                'out' => Product::where('stock', '<=', 0)->count(),
            ],
        ]);
    }
}
