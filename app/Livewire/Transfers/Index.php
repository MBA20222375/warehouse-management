<?php

namespace App\Livewire\Transfers;

use App\Models\Product;
use App\Models\Transfer;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Services\TransferService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public ?int $from_warehouse_id = null;

    public ?int $to_warehouse_id = null;

    public string $notes = '';

    /** @var array<int, array{product_id: ?int, quantity: string}> */
    public array $rows = [['product_id' => null, 'quantity' => '1']];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('stock.view'), 403);

        $warehouses = Warehouse::where('is_active', true)->orderBy('id')->get();
        $this->from_warehouse_id = $warehouses->first()?->id;
        $this->to_warehouse_id = $warehouses->skip(1)->first()?->id;
    }

    public function addRow(): void
    {
        $this->rows[] = ['product_id' => null, 'quantity' => '1'];
    }

    public function removeRow(int $i): void
    {
        unset($this->rows[$i]);
        $this->rows = array_values($this->rows) ?: [['product_id' => null, 'quantity' => '1']];
    }

    public function save(TransferService $service): void
    {
        abort_unless(auth()->user()->can('stock.transfer'), 403);

        $this->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'rows.*.product_id' => 'required|exists:products,id',
            'rows.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        $transfer = $service->transfer($this->from_warehouse_id, $this->to_warehouse_id, auth()->user(), $this->rows, $this->notes ?: null);

        $this->reset(['notes', 'rows']);
        $this->rows = [['product_id' => null, 'quantity' => '1']];
        session()->flash('status', __('Transfer :n completed.', ['n' => $transfer->number]));
    }

    public function render()
    {
        $stock = app(StockService::class);

        return view('livewire.transfers.index', [
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']),
            'available' => collect($this->rows)->map(fn ($r) => ($r['product_id'] ?? null) && $this->from_warehouse_id
                ? $stock->availableIn(Product::find($r['product_id']), (int) $this->from_warehouse_id) : null)->all(),
            'transfers' => Transfer::with(['from', 'to', 'user', 'items.product', 'items.batch'])->latest()->latest('id')->paginate(8),
            'canTransfer' => auth()->user()->can('stock.transfer'),
        ]);
    }
}
