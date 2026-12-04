<?php

namespace App\Livewire\SalesOrders;

use App\Models\SalesOrder;
use App\Services\SalesService;
use App\Services\StockService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public SalesOrder $order;

    /** @var array<int, string> item id => quantity to dispatch */
    public array $dispatch = [];

    public function mount(SalesOrder $order): void
    {
        abort_unless(auth()->user()->can('sales.view'), 403);
        $this->order = $order;
        $this->prepare();
    }

    protected function prepare(): void
    {
        $this->order->load('items.product', 'items.unit', 'customer', 'warehouse', 'user');
        $this->dispatch = $this->order->items->mapWithKeys(fn ($i) => [$i->id => (string) $i->remaining()])->all();
    }

    public function confirm(): void
    {
        abort_unless(auth()->user()->can('sales.manage') && $this->order->status === 'draft', 403);
        $this->order->update(['status' => 'confirmed']);
        session()->flash('status', __('Order confirmed.'));
    }

    public function cancel(): void
    {
        abort_unless(auth()->user()->can('sales.manage') && in_array($this->order->status, ['draft', 'confirmed'], true), 403);
        $this->order->update(['status' => 'cancelled']);
        session()->flash('status', __('Order cancelled.'));
    }

    public function delete()
    {
        abort_unless(auth()->user()->can('sales.manage') && $this->order->status === 'draft', 403);
        $this->order->delete();

        return $this->redirectRoute('sales-orders.index', navigate: true);
    }

    public function dispatchGoods(SalesService $service): void
    {
        abort_unless(auth()->user()->can('sales.dispatch'), 403);

        $lines = collect($this->dispatch)->map(fn ($q, $id) => ['item_id' => $id, 'quantity' => (int) $q])->values()->all();
        $service->dispatch($this->order, auth()->user(), $lines);

        $this->order->refresh();
        $this->prepare();
        session()->flash('status', __('Goods dispatched and stock updated.'));
    }

    public function render()
    {
        $stock = app(StockService::class);

        return view('livewire.sales-orders.show', [
            'available' => $this->order->items->mapWithKeys(fn ($i) => [$i->id => $stock->availableIn($i->product, $this->order->warehouse_id)])->all(),
        ]);
    }
}
