<?php

namespace App\Livewire\Returns;

use App\Models\ReturnOrder;
use App\Services\ReturnService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public ReturnOrder $return;

    public function mount(ReturnOrder $return): void
    {
        abort_unless(auth()->user()->can('returns.view'), 403);
        $this->return = $return;
    }

    public function process(ReturnService $service): void
    {
        abort_unless(auth()->user()->can('returns.manage'), 403);
        $service->process($this->return, auth()->user());
        $this->return->refresh();
        session()->flash('status', __('Return processed.'));
    }

    public function cancel(ReturnService $service): void
    {
        abort_unless(auth()->user()->can('returns.manage'), 403);
        $service->cancel($this->return);
        $this->return->refresh();
        session()->flash('status', __('Return cancelled.'));
    }

    public function render()
    {
        $this->return->load(['items.product', 'items.batch', 'customer', 'supplier', 'salesOrder', 'purchaseOrder', 'warehouse', 'user']);

        return view('livewire.returns.show');
    }
}
