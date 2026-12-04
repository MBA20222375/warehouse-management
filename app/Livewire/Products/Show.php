<?php

namespace App\Livewire\Products;

use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Product $product;

    public function mount(Product $product): void
    {
        abort_unless(auth()->user()->can('catalog.view'), 403);
        $this->product = $product;
    }

    public function render()
    {
        return view('livewire.products.show', [
            'levels' => $this->product->stockLevels()->with(['warehouse', 'location', 'batch'])->where('quantity', '<>', 0)->get(),
            'movements' => $this->product->movements()->with(['user', 'warehouse', 'batch'])->latest()->latest('id')->take(15)->get(),
        ]);
    }
}
