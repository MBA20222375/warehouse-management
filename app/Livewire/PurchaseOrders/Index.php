<?php

namespace App\Livewire\PurchaseOrders;

use App\Models\PurchaseOrder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $status = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('purchases.view'), 403);
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.purchase-orders.index', [
            'orders' => PurchaseOrder::with(['supplier', 'warehouse', 'items'])
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->latest()->latest('id')->paginate(10),
        ]);
    }
}
