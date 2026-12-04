<?php

namespace App\Livewire\Movements;

use App\Livewire\Concerns\StockForm;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use StockForm, WithPagination;

    public string $type = 'in';

    public string $reference = '';

    // Filters
    public string $f_warehouse = '';

    public string $f_type = '';

    public string $f_reason = '';

    public string $f_search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('stock.view'), 403);
        $this->initStockForm();
    }

    public function updating($name): void
    {
        if (str_starts_with($name, 'f_')) {
            $this->resetPage();
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('stock.move'), 403);

        $this->validate(['type' => 'required|in:in,out', 'reference' => 'nullable|string|max:100']);
        $this->postMovement($this->type, 'manual', $this->reference ?: null);

        if ($this->getErrorBag()->isEmpty()) {
            $this->reference = '';
            session()->flash('status', __('Stock movement recorded.'));
        }
    }

    public function render()
    {
        $movements = StockMovement::with(['product', 'user', 'warehouse', 'batch', 'location'])
            ->when($this->f_warehouse !== '', fn ($q) => $q->where('warehouse_id', $this->f_warehouse))
            ->when($this->f_type !== '', fn ($q) => $q->where('type', $this->f_type))
            ->when($this->f_reason !== '', fn ($q) => $q->where('reason', $this->f_reason))
            ->when($this->f_search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('reference', 'like', "%{$this->f_search}%")
                ->orWhereHas('product', fn ($p) => $p->search($this->f_search))))
            ->latest()->latest('id')
            ->paginate(15);

        return view('livewire.movements.index', $this->stockFormData() + [
            'movements' => $movements,
            'reasons' => StockMovement::REASONS,
            'canMove' => auth()->user()->can('stock.move'),
            'allWarehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
