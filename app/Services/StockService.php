<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Record a stock movement and update stock levels atomically.
     *
     * Options: warehouse (Warehouse|int), location_id, batch_id, reason, unit_cost.
     * Outgoing movements without an explicit batch are allocated first-expiry-first-out
     * across the warehouse's stock levels, so one call can write several movements.
     * Returns the first movement written.
     *
     * @throws ValidationException when an outgoing movement exceeds available stock.
     */
    public function move(Product $product, User $user, string $type, int $quantity, ?string $reference = null, ?string $notes = null, array $options = []): StockMovement
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => __('Quantity must be at least 1.')]);
        }

        $warehouse = $options['warehouse'] ?? Warehouse::default();
        $warehouseId = $warehouse instanceof Warehouse ? $warehouse->id : (int) $warehouse;

        $movement = DB::transaction(function () use ($product, $user, $type, $quantity, $reference, $notes, $options, $warehouseId) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = $locked->stock;

            $slices = $type === 'in'
                ? [['batch_id' => $options['batch_id'] ?? null, 'location_id' => $options['location_id'] ?? null, 'quantity' => $quantity]]
                : $this->allocate($locked, $warehouseId, $quantity, $options['batch_id'] ?? null, $options['location_id'] ?? null);

            if ($type === 'in' && $locked->track_batches && empty($options['batch_id'])) {
                throw ValidationException::withMessages(['batch' => __('A batch number is required for this product.')]);
            }

            $first = null;
            $running = $locked->stock;

            foreach ($slices as $slice) {
                $level = StockLevel::where('product_id', $locked->id)
                    ->where('warehouse_id', $warehouseId)
                    ->where('batch_id', $slice['batch_id'])
                    ->where('location_id', $slice['location_id'])
                    ->lockForUpdate()
                    ->first() ?? new StockLevel([
                        'product_id' => $locked->id,
                        'warehouse_id' => $warehouseId,
                        'batch_id' => $slice['batch_id'],
                        'location_id' => $slice['location_id'],
                        'quantity' => 0,
                    ]);

                $level->quantity += $type === 'in' ? $slice['quantity'] : -$slice['quantity'];
                $level->save();

                $running += $type === 'in' ? $slice['quantity'] : -$slice['quantity'];

                $m = StockMovement::create([
                    'product_id' => $locked->id,
                    'user_id' => $user->id,
                    'type' => $type,
                    'quantity' => $slice['quantity'],
                    'stock_after' => $running,
                    'reference' => $reference,
                    'notes' => $notes,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $slice['location_id'],
                    'batch_id' => $slice['batch_id'],
                    'reason' => $options['reason'] ?? 'manual',
                    'unit_cost' => $options['unit_cost'] ?? $locked->cost,
                ]);
                $first ??= $m;
            }

            $locked->update(['stock' => $running]);
            $product->stock = $running;

            return [$first, $locked, $before];
        });

        [$first, $locked, $before] = $movement;

        if ($type === 'out' && $before > $locked->reorder_level && $locked->stock <= $locked->reorder_level) {
            Notification::send(User::alertRecipients(), new LowStockNotification($locked));
        }

        return $first;
    }

    /**
     * Work out which stock levels an outgoing quantity comes from.
     *
     * @return array<int, array{batch_id: ?int, location_id: ?int, quantity: int}>
     * @throws ValidationException
     */
    public function allocate(Product $product, int $warehouseId, int $quantity, ?int $batchId = null, ?int $locationId = null): array
    {
        $levels = StockLevel::query()
            ->where('stock_levels.product_id', $product->id)
            ->where('stock_levels.warehouse_id', $warehouseId)
            ->where('stock_levels.quantity', '>', 0)
            ->when($batchId, fn ($q) => $q->where('stock_levels.batch_id', $batchId))
            ->when($locationId, fn ($q) => $q->where('stock_levels.location_id', $locationId))
            ->leftJoin('batches', 'batches.id', '=', 'stock_levels.batch_id')
            // Expired batches are never picked automatically.
            ->when(! $batchId, fn ($q) => $q->where(fn ($q) => $q->whereNull('batches.expires_at')->orWhere('batches.expires_at', '>=', today()->toDateString())))
            ->orderByRaw('batches.expires_at IS NULL, batches.expires_at ASC')
            ->orderBy('stock_levels.id')
            ->select('stock_levels.*')
            ->lockForUpdate()
            ->get();

        $available = $levels->sum('quantity');

        if ($available < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => __('Not enough stock. Available: :qty :unit.', ['qty' => $available, 'unit' => $product->unitLabel()]),
            ]);
        }

        $slices = [];
        $left = $quantity;

        foreach ($levels as $level) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, $level->quantity);
            $slices[] = ['batch_id' => $level->batch_id, 'location_id' => $level->location_id, 'quantity' => $take];
            $left -= $take;
        }

        return $slices;
    }

    /** Find or create a batch for a product. */
    public function batch(Product $product, ?string $number, ?string $expiresAt = null, ?string $manufacturedAt = null): ?Batch
    {
        if (! $number) {
            return null;
        }

        $batch = Batch::firstOrCreate(['product_id' => $product->id, 'batch_number' => $number]);

        $batch->fill(array_filter([
            'expires_at' => $expiresAt,
            'manufactured_at' => $manufacturedAt,
        ]))->save();

        return $batch;
    }

    public function availableIn(Product $product, int|Warehouse $warehouse): int
    {
        $id = $warehouse instanceof Warehouse ? $warehouse->id : $warehouse;

        return (int) StockLevel::where('product_id', $product->id)->where('warehouse_id', $id)->sum('quantity');
    }
}
