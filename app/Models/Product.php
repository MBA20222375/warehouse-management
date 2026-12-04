<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use LogsActivity;

    protected $fillable = [
        'sku', 'barcode', 'name', 'description', 'category_id', 'supplier_id',
        'unit', 'unit_id', 'cost', 'price', 'stock', 'reorder_level', 'reorder_quantity',
        'track_batches', 'has_expiry', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'track_batches' => 'boolean',
            'has_expiry' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Products created with an opening quantity (seeders, imports, tests) get
        // that quantity placed in the default warehouse so levels always add up.
        static::created(function (Product $product) {
            if ($product->stock > 0 && ! $product->stockLevels()->exists()) {
                $product->stockLevels()->create([
                    'warehouse_id' => Warehouse::default()->id,
                    'quantity' => $product->stock,
                ]);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function unitOfMeasure(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function unitLabel(): string
    {
        return $this->unitOfMeasure?->symbol ?? $this->unit;
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->reorder_level;
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'reorder_level');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn ($q) => $q->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('barcode', 'like', "%{$term}%");
        }));
    }

    /** Find by exact barcode or SKU (what a scanner types). */
    public static function findByCode(string $code): ?self
    {
        $code = trim($code);

        return $code === '' ? null : static::where('barcode', $code)->orWhere('sku', $code)->first();
    }
}
