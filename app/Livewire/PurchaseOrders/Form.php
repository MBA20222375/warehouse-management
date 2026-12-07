<?php

namespace App\Livewire\PurchaseOrders;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\DocumentNumber;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?PurchaseOrder $order = null;

    public ?int $supplier_id = null;

    public ?int $warehouse_id = null;

    public string $expected_at = '';

    public string $notes = '';

    /** @var array<int, array{product_id: ?int, unit_id: ?int, quantity: string, unit_cost: string}> */
    public array $rows = [];

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('purchases.manage'), 403);
    }

    public function mount(?PurchaseOrder $order = null): void
    {
        abort_unless(auth()->user()->can('purchases.manage'), 403);
        $this->warehouse_id = Warehouse::default()->id;

        if ($order?->exists) {
            abort_unless($order->status === 'draft', 403, __('Only draft orders can be edited.'));
            $this->order = $order;
            $this->supplier_id = $order->supplier_id;
            $this->warehouse_id = $order->warehouse_id;
            $this->expected_at = $order->expected_at?->format('Y-m-d') ?? '';
            $this->notes = $order->notes ?? '';
            $this->rows = $order->items->map(fn ($i) => [
                'product_id' => $i->product_id, 'unit_id' => $i->unit_id, 'quantity' => (string) $i->quantity, 'unit_cost' => (string) $i->unit_cost,
            ])->all();
        } else {
            $this->rows = [['product_id' => null, 'unit_id' => null, 'quantity' => '1', 'unit_cost' => '0']];
        }
    }

    public function addRow(): void
    {
        $this->rows[] = ['product_id' => null, 'unit_id' => null, 'quantity' => '1', 'unit_cost' => '0'];
    }

    public function removeRow(int $i): void
    {
        unset($this->rows[$i]);
        $this->rows = array_values($this->rows);
    }

    /** Pre-fill the cost when a product is picked. */
    public function updated($name, $value): void
    {
        if (preg_match('/^rows\.(\d+)\.product_id$/', $name, $m) && $value) {
            $p = Product::find($value);
            $this->rows[$m[1]]['unit_cost'] = (string) ($p?->cost ?? 0);
            $this->rows[$m[1]]['unit_id'] = $p?->unit_id;
            if (! $this->supplier_id && $p?->supplier_id) {
                $this->supplier_id = $p->supplier_id;
            }
        }
    }

    public function save()
    {
        $this->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'expected_at' => 'nullable|date',
            'notes' => 'nullable|string|max:255',
            'rows' => 'required|array|min:1',
            'rows.*.product_id' => 'required|exists:products,id',
            'rows.*.unit_id' => 'nullable|exists:units,id',
            'rows.*.quantity' => 'required|integer|min:1',
            'rows.*.unit_cost' => 'required|numeric|min:0',
        ]);

        $order = $this->order ?? new PurchaseOrder(['number' => DocumentNumber::next('PO', PurchaseOrder::class), 'status' => 'draft', 'user_id' => auth()->id()]);
        $order->fill([
            'supplier_id' => $this->supplier_id, 'warehouse_id' => $this->warehouse_id,
            'expected_at' => $this->expected_at ?: null, 'notes' => $this->notes ?: null,
        ])->save();

        $order->items()->delete();
        foreach ($this->rows as $row) {
            $product = Product::with('unitOfMeasure')->find($row['product_id']);
            $unit = $row['unit_id'] ? Unit::find($row['unit_id']) : null;
            $order->items()->create([
                'product_id' => $product->id,
                'unit_id' => $unit?->id,
                'unit_factor' => $unit ? $unit->factorFor($product->unitOfMeasure) : 1,
                'quantity' => $row['quantity'],
                'unit_cost' => $row['unit_cost'],
            ]);
        }

        session()->flash('status', __('Purchase order saved.'));

        return $this->redirectRoute('purchase-orders.show', $order, navigate: true);
    }

    public function render()
    {
        return view('livewire.purchase-orders.form', [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'symbol']),
        ]);
    }
}
