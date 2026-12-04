<?php

namespace App\Livewire\PurchaseOrders;

use App\Models\Location;
use App\Models\PurchaseOrder;
use App\Services\PurchaseService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public PurchaseOrder $order;

    /** @var array<int, array{quantity: string, batch_number: string, expires_at: string, location_id: ?int}> */
    public array $receive = [];

    public function mount(PurchaseOrder $order): void
    {
        abort_unless(auth()->user()->can('purchases.view'), 403);
        $this->order = $order;
        $this->prepare();
    }

    protected function prepare(): void
    {
        $this->order->load('items.product', 'items.unit', 'supplier', 'warehouse', 'user');
        $this->receive = $this->order->items->mapWithKeys(fn ($i) => [$i->id => [
            'quantity' => (string) $i->remaining(), 'batch_number' => '', 'expires_at' => '', 'location_id' => null,
        ]])->all();
    }

    public function markOrdered(): void
    {
        abort_unless(auth()->user()->can('purchases.manage') && $this->order->status === 'draft', 403);
        $this->order->update(['status' => 'ordered']);
        session()->flash('status', __('Order marked as ordered.'));
    }

    public function cancel(): void
    {
        abort_unless(auth()->user()->can('purchases.manage') && in_array($this->order->status, ['draft', 'ordered'], true), 403);
        $this->order->update(['status' => 'cancelled']);
        session()->flash('status', __('Order cancelled.'));
    }

    public function delete()
    {
        abort_unless(auth()->user()->can('purchases.manage') && $this->order->status === 'draft', 403);
        $this->order->delete();

        return $this->redirectRoute('purchase-orders.index', navigate: true);
    }

    public function receiveGoods(PurchaseService $service): void
    {
        abort_unless(auth()->user()->can('purchases.receive'), 403);

        $lines = collect($this->receive)->map(fn ($r, $itemId) => [
            'item_id' => $itemId,
            'quantity' => (int) $r['quantity'],
            'batch_number' => $r['batch_number'] ?: null,
            'expires_at' => $r['expires_at'] ?: null,
            'location_id' => $r['location_id'] ?: null,
        ])->values()->all();

        $service->receive($this->order, auth()->user(), $lines);

        $this->order->refresh();
        $this->prepare();
        session()->flash('status', __('Goods received and stock updated.'));
    }

    public function render()
    {
        return view('livewire.purchase-orders.show', [
            'locations' => Location::where('warehouse_id', $this->order->warehouse_id)->orderBy('code')->get(['id', 'code']),
        ]);
    }
}
