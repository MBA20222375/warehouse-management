<?php

namespace App\Livewire\Returns;

use App\Models\Batch;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Services\ReturnService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public string $type = 'sales';

    public ?int $orderId = null;

    public string $settlement = 'refund';

    public string $reason = '';

    public string $notes = '';

    public string $returnedAt = '';

    /** @var array<int, array{item_id: int, name: string, max: int, quantity: int|string, price: float, batch_id: int|string|null, needs_batch: bool}> */
    public array $lines = [];

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('returns.manage'), 403);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('returns.manage'), 403);
        $this->returnedAt = today()->toDateString();

        if (in_array(request('type'), ['sales', 'purchase'], true)) {
            $this->type = request('type');
        }
    }

    public function updatedType(): void
    {
        $this->orderId = null;
        $this->lines = [];
    }

    public function updatedOrderId(): void
    {
        $this->lines = [];
        if (! $this->orderId) {
            return;
        }

        $service = app(ReturnService::class);
        $order = $this->type === 'sales' ? SalesOrder::with('items.product')->find($this->orderId) : PurchaseOrder::with('items.product')->find($this->orderId);

        foreach ($order?->items ?? [] as $item) {
            $max = $service->returnable($this->type, $item->id);
            if ($max <= 0) {
                continue;
            }
            $this->lines[] = [
                'item_id' => $item->id,
                'name' => $item->product->name,
                'max' => $max,
                'quantity' => 0,
                'price' => (float) ($this->type === 'sales' ? $item->unit_price : $item->unit_cost),
                'batch_id' => null,
                'needs_batch' => $this->type === 'sales' && $item->product->track_batches,
                'product_id' => $item->product_id,
            ];
        }
    }

    public function save(ReturnService $service)
    {
        $this->validate([
            'type' => 'required|in:sales,purchase',
            'orderId' => 'required|integer',
            'settlement' => 'required|in:refund,credit',
            'returnedAt' => 'required|date',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:255',
        ]);

        foreach ($this->lines as $i => $line) {
            if ((int) $line['quantity'] > 0 && $line['needs_batch'] && ! $line['batch_id']) {
                $this->addError("lines.$i.batch_id", __('Choose a batch.'));

                return;
            }
        }

        $return = $service->create(auth()->user(), [
            'type' => $this->type, 'order_id' => $this->orderId, 'settlement' => $this->settlement,
            'reason' => $this->reason ?: null, 'notes' => $this->notes ?: null, 'returned_at' => $this->returnedAt,
        ], array_map(fn ($l) => ['item_id' => $l['item_id'], 'quantity' => (int) $l['quantity'], 'batch_id' => $l['batch_id'] ?: null], $this->lines));

        session()->flash('status', __('Return :number saved. Process it to update stock.', ['number' => $return->number]));

        return $this->redirectRoute('returns.show', $return, navigate: true);
    }

    public function render()
    {
        $orders = $this->type === 'sales'
            ? SalesOrder::with('customer')->whereIn('status', ['dispatched', 'partial'])->latest('id')->get()->map(fn ($o) => ['id' => $o->id, 'label' => $o->number.' - '.$o->customer->name])
            : PurchaseOrder::with('supplier')->whereIn('status', ['received', 'partial'])->latest('id')->get()->map(fn ($o) => ['id' => $o->id, 'label' => $o->number.' - '.$o->supplier->name]);

        $batches = collect($this->lines)->pluck('product_id')->filter()->unique()->mapWithKeys(fn ($id) => [$id => Batch::where('product_id', $id)->orderBy('expires_at')->get(['id', 'batch_number', 'expires_at'])]);

        return view('livewire.returns.form', ['orders' => $orders, 'batches' => $batches]);
    }
}
