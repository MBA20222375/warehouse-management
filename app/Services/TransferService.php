<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferService
{
    public function __construct(private StockService $stock) {}

    /**
     * Move stock between warehouses in one transaction.
     * Batches travel with the stock, so expiry tracking survives the transfer.
     *
     * @param array<int, array{product_id: int, quantity: int, to_location_id?: ?int}> $items
     */
    public function transfer(int $fromId, int $toId, User $user, array $items, ?string $notes = null): Transfer
    {
        if ($fromId === $toId) {
            throw ValidationException::withMessages(['to_warehouse_id' => __('Source and destination must be different warehouses.')]);
        }

        return DB::transaction(function () use ($fromId, $toId, $user, $items, $notes) {
            $transfer = Transfer::create([
                'number' => DocumentNumber::next('TR', Transfer::class),
                'from_warehouse_id' => $fromId,
                'to_warehouse_id' => $toId,
                'user_id' => $user->id,
                'status' => 'completed',
                'notes' => $notes,
            ]);

            foreach ($items as $row) {
                $product = Product::findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];
                if ($qty <= 0) {
                    throw ValidationException::withMessages(['items' => __('Quantity must be at least 1.')]);
                }

                $slices = $this->stock->allocate($product, $fromId, $qty);

                foreach ($slices as $slice) {
                    $this->stock->move($product, $user, 'out', $slice['quantity'], $transfer->number, $notes,
                        ['warehouse' => $fromId, 'batch_id' => $slice['batch_id'], 'location_id' => $slice['location_id'], 'reason' => 'transfer']);
                    $this->stock->move($product, $user, 'in', $slice['quantity'], $transfer->number, $notes,
                        ['warehouse' => $toId, 'batch_id' => $slice['batch_id'], 'location_id' => $row['to_location_id'] ?? null, 'reason' => 'transfer']);

                    $transfer->items()->create(['product_id' => $product->id, 'batch_id' => $slice['batch_id'], 'quantity' => $slice['quantity']]);
                }
            }

            ActivityLog::record('transferred', $transfer, __('Transfer :n completed', ['n' => $transfer->number]));

            return $transfer;
        });
    }
}
