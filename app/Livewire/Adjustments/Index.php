<?php

namespace App\Livewire\Adjustments;

use App\Livewire\Concerns\StockForm;
use App\Models\StockMovement;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use StockForm, WithPagination;

    public const CAUSES = ['damaged', 'lost', 'expired', 'found', 'correction', 'other'];

    public string $direction = 'out';

    public string $cause = 'damaged';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('stock.adjust'), 403);
        $this->initStockForm();
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('stock.adjust'), 403);

        $this->validate(['direction' => 'required|in:in,out', 'cause' => 'required|in:'.implode(',', self::CAUSES)]);
        $this->postMovement($this->direction, 'adjustment', 'ADJ-'.strtoupper($this->cause));

        if ($this->getErrorBag()->isEmpty()) {
            session()->flash('status', __('Adjustment recorded.'));
        }
    }

    public function render()
    {
        return view('livewire.adjustments.index', $this->stockFormData() + [
            'causes' => self::CAUSES,
            'adjustments' => StockMovement::with(['product', 'user', 'warehouse'])->where('reason', 'adjustment')->latest()->latest('id')->paginate(10),
        ]);
    }
}
