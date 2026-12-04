<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Unit extends Model
{
    use LogsActivity;

    protected $guarded = [];

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(self::class, 'base_unit_id');
    }

    /** How many of the product's base units one of this unit contains. */
    public function factorFor(?Unit $productUnit): int
    {
        if (! $productUnit || $productUnit->id === $this->id) {
            return 1;
        }

        return $this->base_unit_id === $productUnit->id ? max(1, (int) $this->factor) : 1;
    }
}
