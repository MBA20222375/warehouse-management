<?php

namespace App\Livewire\SalesOrders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\DocumentNumber;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?SalesOrder $order = null;

    public ?int $customer_id = null;

    public ?int $warehouse_id = null;

    public string $notes = '';

    /** @var array<int, array{product_id: ?int, unit_id: ?int, quantity: string, unit_price: string}> */
    public array $rows = [];

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('sales.manage'), 403);
    }

    public function mount(?SalesOrder $order = null): void
    {
        abort_unless(auth()->user()->can('sales.manage'), 403);
        $this->warehouse_id = Warehouse::default()->id;

        if ($order?->exists) {
            abort_unless($order->status === 'draft', 403, __('Only draft orders can be edited.'));
            $this->order = $order;
            $this->customer_id = $order->customer_id;
            $this->warehouse_id = $order->warehouse_id;
            $this->notes = $order->notes ?? '';
            $this->rows = $order->items->map(fn ($i) => [
                'product_id' => $i->product_id, 'unit_id' => $i->unit_id, 'quantity' => (string) $i->quantity, 'unit_price' => (string) $i->unit_price,
            ])->all();
        } else {
            $this->rows = [['product_id' => null, 'unit_id' => null, 'quantity' => '1', 'unit_price' => '0']];
        }
    }

    public function addRow(): void
    {
        $this->rows[] = ['product_id' => null, 'unit_id' => null, 'quantity' => '1', 'unit_price' => '0'];
    }

    public function removeRow(int $i): void
    {
        unset($this->rows[$i]);
        $this->rows = array_values($this->rows);
    }

    public function updated($name, $value): void
    {
        if (preg_match('/^rows\.(\d+)\.product_id$/', $name, $m) && $value) {
            $p = Product::find($value);
            $this->rows[$m[1]]['unit_price'] = (string) ($p?->price ?? 0);
            $this->rows[$m[1]]['unit_id'] = $p?->unit_id;
        }
    }

    public function save()
    {
        $this->validate([
            'customer_id' => 'required|exists:customers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'notes' => 'nullable|string|max:255',
            'rows' => 'required|array|min:1',
            'rows.*.product_id' => 'required|exists:products,id',
            'rows.*.unit_id' => 'nullable|exists:units,id',
            'rows.*.quantity' => 'required|integer|min:1',
            'rows.*.unit_price' => 'required|numeric|min:0',
        ]);

        $order = $this->order ?? new SalesOrder(['number' => DocumentNumber::next('SO', SalesOrder::class), 'status' => 'draft', 'user_id' => auth()->id()]);
        $order->fill(['customer_id' => $this->customer_id, 'warehouse_id' => $this->warehouse_id, 'notes' => $this->notes ?: null])->save();

        $order->items()->delete();
        foreach ($this->rows as $row) {
            $product = Product::with('unitOfMeasure')->find($row['product_id']);
            $unit = $row['unit_id'] ? Unit::find($row['unit_id']) : null;
            $order->items()->create([
                'product_id' => $product->id,
                'unit_id' => $unit?->id,
                'unit_factor' => $unit ? $unit->factorFor($product->unitOfMeasure) : 1,
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
            ]);
        }

        session()->flash('status', __('Sales order saved.'));

        return $this->redirectRoute('sales-orders.show', $order, navigate: true);
    }

    public function render()
    {
        return view('livewire.sales-orders.form', [
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'symbol']),
        ]);
    }
}
