<?php

namespace App\Livewire\Concerns;

use App\Models\Batch;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Services\StockService;

/**
 * Shared state and helpers for pages that post a single stock movement
 * (movements and adjustments): warehouse, product (scan or pick), batch, bin.
 */
trait StockForm
{
    public ?int $warehouse_id = null;

    public ?int $product_id = null;

    public string $code = '';

    public string $quantity = '1';

    public string $batch_number = '';

    public string $expires_at = '';

    public ?int $batch_id = null;

    public ?int $location_id = null;

    public string $notes = '';

    protected function initStockForm(): void
    {
        $this->warehouse_id = Warehouse::default()->id;
    }

    /** Scanner support: the input sends Enter after the code. */
    public function lookupCode(): void
    {
        $product = Product::findByCode($this->code);

        if (! $product) {
            $this->addError('code', __('No product matches this barcode or SKU.'));

            return;
        }

        $this->resetErrorBag('code');
        $this->product_id = $product->id;
        $this->code = '';
    }

    public function updatedProductId(): void
    {
        $this->batch_id = null;
        $this->batch_number = '';
        $this->expires_at = '';
    }

    public function updatedWarehouseId(): void
    {
        $this->location_id = null;
        $this->batch_id = null;
    }

    protected function selectedProduct(): ?Product
    {
        return $this->product_id ? Product::find($this->product_id) : null;
    }

    /** Batches with stock in the chosen warehouse (for outgoing movements). */
    protected function stockBatches()
    {
        if (! $this->product_id) {
            return collect();
        }

        return StockLevel::with('batch')
            ->where('product_id', $this->product_id)->where('warehouse_id', $this->warehouse_id)
            ->where('quantity', '>', 0)->whereNotNull('batch_id')->get()
            ->groupBy('batch_id')
            ->map(fn ($rows) => ['batch' => $rows->first()->batch, 'quantity' => $rows->sum('quantity')])
            ->sortBy(fn ($r) => $r['batch']->expires_at?->timestamp ?? PHP_INT_MAX)
            ->values();
    }

    protected function stockFormData(): array
    {
        return [
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'stock']),
            'locations' => Location::where('warehouse_id', $this->warehouse_id)->orderBy('code')->get(['id', 'code']),
            'product' => $this->selectedProduct(),
            'stockBatches' => $this->stockBatches(),
            'available' => $this->product_id ? app(StockService::class)->availableIn($this->selectedProduct(), (int) $this->warehouse_id) : null,
        ];
    }

    /** Post the movement using the form state. Returns true on success. */
    protected function postMovement(string $type, string $reason, ?string $reference = null): void
    {
        $this->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'batch_number' => 'nullable|string|max:50',
            'expires_at' => 'nullable|date',
            'location_id' => 'nullable|exists:locations,id',
            'notes' => 'nullable|string|max:255',
        ]);

        $stock = app(StockService::class);
        $product = $this->selectedProduct();
        $options = ['warehouse' => $this->warehouse_id, 'location_id' => $this->location_id, 'reason' => $reason];

        if ($type === 'in') {
            $batch = $stock->batch($product, $this->batch_number ?: null, $this->expires_at ?: null);
            if ($product->has_expiry && ! $batch?->expires_at) {
                $this->addError('expires_at', __('An expiry date is required for this product.'));

                return;
            }
            $options['batch_id'] = $batch?->id;
        } elseif ($this->batch_id) {
            $options['batch_id'] = $this->batch_id;
        }

        $stock->move($product, auth()->user(), $type, (int) $this->quantity, $reference, $this->notes ?: null, $options);

        $this->reset(['product_id', 'quantity', 'batch_number', 'expires_at', 'batch_id', 'location_id', 'notes', 'code']);
        $this->quantity = '1';
    }
}
