<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    /** The warehouse used when none is specified. Created on first use. */
    public static function default(): self
    {
        return static::where('is_default', true)->first()
            ?? static::orderBy('id')->first()
            ?? static::create(['code' => 'MAIN', 'name' => 'Main Warehouse', 'is_default' => true]);
    }
}
