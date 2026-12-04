<?php

namespace App\Livewire\Stocktakes;

use App\Models\Stocktake;
use App\Services\StocktakeService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Stocktake $take;

    /** @var array<int, string> item id => counted quantity ('' = not counted) */
    public array $counts = [];

    public string $scan = '';

    public function mount(Stocktake $stocktake): void
    {
        abort_unless(auth()->user()->can('stocktakes.view'), 403);
        $this->take = $stocktake;
        $this->counts = $stocktake->items->mapWithKeys(fn ($i) => [$i->id => $i->counted_quantity === null ? '' : (string) $i->counted_quantity])->all();
    }

    public function saveCounts(): void
    {
        abort_unless(auth()->user()->can('stocktakes.manage') && $this->take->status === 'open', 403);
        $this->validate(['counts.*' => 'nullable|integer|min:0']);

        foreach ($this->take->items as $item) {
            $v = $this->counts[$item->id] ?? '';
            $item->update(['counted_quantity' => $v === '' ? null : (int) $v]);
        }

        $this->take->refresh();
        session()->flash('status', __('Counts saved.'));
    }

    /** Scanning a product adds one to its count (when it has a single line). */
    public function scanItem(): void
    {
        $product = \App\Models\Product::findByCode($this->scan);
        $this->scan = '';

        if (! $product) {
            $this->addError('scan', __('No product matches this barcode or SKU.'));

            return;
        }

        $item = $this->take->items->where('product_id', $product->id)->first();
        if (! $item) {
            $this->addError('scan', __('This product is not on the count sheet.'));

            return;
        }

        $this->counts[$item->id] = (string) (((int) ($this->counts[$item->id] ?: 0)) + 1);
    }

    public function complete(StocktakeService $service): void
    {
        abort_unless(auth()->user()->can('stocktakes.manage'), 403);
        $this->saveCounts();
        $service->complete($this->take, auth()->user());
        $this->take->refresh();
        session()->flash('status', __('Stocktake completed. Variances were posted as stock adjustments.'));
    }

    public function cancel(): void
    {
        abort_unless(auth()->user()->can('stocktakes.manage') && $this->take->status === 'open', 403);
        $this->take->update(['status' => 'cancelled']);
    }

    public function render()
    {
        return view('livewire.stocktakes.show', [
            'items' => $this->take->items()->with(['product', 'batch', 'location'])->get()->sortBy(fn ($i) => $i->product->name)->values(),
            'warehouse' => $this->take->warehouse,
        ]);
    }
}
