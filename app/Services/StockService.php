<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Record a stock movement and update the product's stock atomically.
     *
     * @throws ValidationException when an outgoing movement exceeds available stock.
     */
    public function move(Product $product, User $user, string $type, int $quantity, ?string $reference = null, ?string $notes = null): StockMovement
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be at least 1.']);
        }

        return DB::transaction(function () use ($product, $user, $type, $quantity, $reference, $notes) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            $newStock = $type === 'in'
                ? $locked->stock + $quantity
                : $locked->stock - $quantity;

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Not enough stock. Available: {$locked->stock} {$locked->unit}(s).",
                ]);
            }

            $locked->update(['stock' => $newStock]);

            return $locked->movements()->create([
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $quantity,
                'stock_after' => $newStock,
                'reference' => $reference,
                'notes' => $notes,
            ]);
        });
    }
}
