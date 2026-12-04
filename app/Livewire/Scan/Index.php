<?php

namespace App\Livewire\Scan;

use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    #[Url(as: 'code')]
    public string $code = '';

    public ?int $productId = null;

    public bool $notFound = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('stock.view'), 403);

        if ($this->code !== '') {
            $this->lookup();
        }
    }

    public function lookup(): void
    {
        $product = Product::findByCode($this->code);
        $this->productId = $product?->id;
        $this->notFound = ! $product && trim($this->code) !== '';
        $this->dispatch('scan-done');
    }

    public function render()
    {
        $product = $this->productId ? Product::with(['category', 'supplier', 'stockLevels.warehouse', 'stockLevels.location', 'stockLevels.batch'])->find($this->productId) : null;

        return view('livewire.scan.index', ['product' => $product]);
    }
}
