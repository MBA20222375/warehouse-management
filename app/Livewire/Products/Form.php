<?php

namespace App\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Barcode;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?Product $product = null;

    public string $sku = '';

    public string $barcode = '';

    public string $name = '';

    public string $description = '';

    public ?int $category_id = null;

    public ?int $supplier_id = null;

    public string $unit = 'piece';

    public ?int $unit_id = null;

    public string $cost = '0';

    public string $price = '0';

    public string $reorder_level = '0';

    public string $reorder_quantity = '0';

    public bool $track_batches = false;

    public bool $has_expiry = false;

    public bool $is_active = true;

    // Opening stock (new products only)
    public string $opening_quantity = '0';

    public ?int $opening_warehouse_id = null;

    public string $opening_batch = '';

    public string $opening_expiry = '';

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('catalog.manage'), 403);
    }

    public function mount(?Product $product = null): void
    {
        abort_unless(auth()->user()->can('catalog.manage'), 403);

        $this->opening_warehouse_id = Warehouse::default()->id;

        if ($product?->exists) {
            $this->product = $product;
            foreach (['sku', 'name', 'unit'] as $f) {
                $this->$f = $product->$f;
            }
            $this->barcode = $product->barcode ?? '';
            $this->description = $product->description ?? '';
            $this->category_id = $product->category_id;
            $this->supplier_id = $product->supplier_id;
            $this->unit_id = $product->unit_id;
            $this->cost = (string) $product->cost;
            $this->price = (string) $product->price;
            $this->reorder_level = (string) $product->reorder_level;
            $this->reorder_quantity = (string) $product->reorder_quantity;
            $this->track_batches = $product->track_batches;
            $this->has_expiry = $product->has_expiry;
            $this->is_active = $product->is_active;
        } else {
            // The unit label is free text stored on the product, so a new product
            // should start with the label in the interface language, not "piece".
            $this->unit = __('piece');
        }
    }

    public function generateBarcode(): void
    {
        $this->barcode = Barcode::generate();
    }

    protected function rules(): array
    {
        $id = $this->product?->id ?? 'NULL';

        return [
            'sku' => 'required|string|max:50|unique:products,sku,'.$id,
            'barcode' => 'nullable|string|max:64|unique:products,barcode,'.$id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'unit' => 'required|string|max:20',
            'unit_id' => 'nullable|exists:units,id',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'reorder_level' => 'required|integer|min:0',
            'reorder_quantity' => 'required|integer|min:0',
            'track_batches' => 'boolean',
            'has_expiry' => 'boolean',
            'is_active' => 'boolean',
            'opening_quantity' => 'required|integer|min:0',
            'opening_warehouse_id' => 'nullable|exists:warehouses,id',
            'opening_batch' => 'nullable|string|max:50',
            'opening_expiry' => 'nullable|date',
        ];
    }

    public function save(StockService $stock)
    {
        $data = $this->validate();
        $opening = collect($data)->only(['opening_quantity', 'opening_warehouse_id', 'opening_batch', 'opening_expiry']);
        $data = collect($data)->except($opening->keys()->all())->all();
        $data['barcode'] = $data['barcode'] ?: null;

        if ($data['has_expiry']) {
            $data['track_batches'] = true; // expiry is tracked per batch
        }
        if ($data['unit_id']) {
            $data['unit'] = Unit::find($data['unit_id'])->symbol;
        }

        if ($this->product) {
            $this->product->update($data);
            session()->flash('status', __('Product updated.'));
        } else {
            $product = Product::create($data + ['stock' => 0]);

            if ((int) $opening['opening_quantity'] > 0) {
                $batch = $stock->batch($product, $opening['opening_batch'] ?: ($product->track_batches ? 'OPENING' : null), $opening['opening_expiry'] ?: null);
                $stock->move($product, auth()->user(), 'in', (int) $opening['opening_quantity'], 'OPENING', __('Opening stock'), [
                    'warehouse' => $opening['opening_warehouse_id'] ?: Warehouse::default()->id,
                    'batch_id' => $batch?->id,
                    'reason' => 'opening',
                    'unit_cost' => $product->cost,
                ]);
            }

            session()->flash('status', __('Product created.'));
        }

        return $this->redirectRoute('products.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.products.form', [
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
        ]);
    }
}
