<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\StockLevel;
use App\Models\Stocktake;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StocktakeService
{
    public function __construct(private StockService $stock) {}

    /** Open a count sheet with a snapshot of what the system expects to find. */
    public function start(int $warehouseId, User $user, ?int $categoryId = null, ?string $notes = null): Stocktake
    {
        return DB::transaction(function () use ($warehouseId, $user, $categoryId, $notes) {
            $take = Stocktake::create([
                'number' => DocumentNumber::next('ST', Stocktake::class),
                'warehouse_id' => $warehouseId,
                'user_id' => $user->id,
                'notes' => $notes,
            ]);

            StockLevel::with('product')
                ->where('warehouse_id', $warehouseId)
                ->where('quantity', '>', 0)
                ->when($categoryId, fn ($q) => $q->whereHas('product', fn ($p) => $p->where('category_id', $categoryId)))
                ->get()
                ->each(fn ($level) => $take->items()->create([
                    'product_id' => $level->product_id,
                    'batch_id' => $level->batch_id,
                    'location_id' => $level->location_id,
                    'expected_quantity' => $level->quantity,
                ]));

            return $take;
        });
    }

    /** Post every counted variance as a stock adjustment and close the count. */
    public function complete(Stocktake $take, User $user): Stocktake
    {
        if ($take->status !== 'open') {
            throw ValidationException::withMessages(['stocktake' => __('This stocktake is already closed.')]);
        }

        return DB::transaction(function () use ($take, $user) {
            $take->load('items.product');

            foreach ($take->items as $item) {
                $variance = $item->variance();
                if (! $variance) {
                    continue;
                }

                $this->stock->move(
                    $item->product, $user, $variance > 0 ? 'in' : 'out', abs($variance), $take->number,
                    __('Stocktake variance'),
                    ['warehouse' => $take->warehouse_id, 'batch_id' => $item->batch_id, 'location_id' => $item->location_id, 'reason' => 'stocktake']
                );
            }

            $take->update(['status' => 'completed', 'completed_at' => now()]);
            ActivityLog::record('completed', $take, __('Stocktake :n completed', ['n' => $take->number]));

            return $take;
        });
    }
}
