<?php

namespace App\Livewire\Products;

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

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(Product $product): void
    {
        $product->delete();
        session()->flash('status', 'Product deleted.');
    }

    public function render()
    {
        $products = Product::query()
            ->with(['category', 'supplier'])
            ->when($this->search !== '', function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('sku', 'like', '%'.$this->search.'%');
            })
            ->when($this->lowStockOnly, fn ($q) => $q->lowStock())
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.products.index', ['products' => $products]);
    }
}
