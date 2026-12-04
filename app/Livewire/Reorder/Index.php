<?php

namespace App\Livewire\Reorder;

use App\Services\ReorderService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()->can('purchases.view'), 403);
    }

    public function createOrders(ReorderService $service)
    {
        abort_unless(auth()->user()->can('purchases.manage'), 403);

        $orders = $service->createDrafts(auth()->user());

        if ($orders->isEmpty()) {
            session()->flash('error', __('Nothing to order: no suggested product has a supplier.'));

            return;
        }

        session()->flash('status', __(':n draft purchase orders created.', ['n' => $orders->count()]));

        return $this->redirectRoute('purchase-orders.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.reorder.index', ['rows' => app(ReorderService::class)->suggestions()]);
    }
}
