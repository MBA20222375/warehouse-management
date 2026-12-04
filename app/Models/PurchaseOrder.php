<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expected_at' => 'date'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function total(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->quantity * $i->unit_cost);
    }

    public function isReceivable(): bool
    {
        return in_array($this->status, ['ordered', 'partial'], true);
    }
}
