<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A sales return (customer sends goods back) or purchase return (goods sent back to a supplier). */
class ReturnOrder extends Model
{
    use LogsActivity;

    protected $table = 'returns';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['returned_at' => 'date', 'processed_at' => 'datetime', 'total' => 'decimal:2'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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

    public function isSales(): bool
    {
        return $this->type === 'sales';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** Customer or supplier name, depending on the type. */
    public function partyName(): string
    {
        return (string) ($this->isSales() ? $this->customer?->name : $this->supplier?->name);
    }

    public function originalNumber(): ?string
    {
        return $this->isSales() ? $this->salesOrder?->number : $this->purchaseOrder?->number;
    }
}
