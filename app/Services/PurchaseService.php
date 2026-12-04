<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /**
     * Receive goods against a purchase order (partial receipts allowed).
     *
     * @param array<int, array{item_id: int, quantity: int, batch_number?: ?string, expires_at?: ?string, location_id?: ?int}> $lines
     */
    public function receive(PurchaseOrder $order, User $user, array $lines): PurchaseOrder
    {
        if (! $order->isReceivable()) {
            throw ValidationException::withMessages(['order' => __('This order cannot be received in its current status.')]);
        }

        return DB::transaction(function () use ($order, $user, $lines) {
            $order->load('items.product');
            $received = 0;

            foreach ($lines as $line) {
                $qty = (int) ($line['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $item = $order->items->firstWhere('id', $line['item_id']);
                if (! $item) {
                    throw ValidationException::withMessages(['order' => __('Unknown order line.')]);
                }
                if ($qty > $item->remaining()) {
                    throw ValidationException::withMessages(['order' => __('Cannot receive more than the remaining quantity for :product.', ['product' => $item->product->name])]);
                }

                $product = $item->product;
                $batch = $this->stock->batch($product, $line['batch_number'] ?? null, $line['expires_at'] ?? null);

                if ($product->has_expiry && ! ($line['expires_at'] ?? null) && ! $batch?->expires_at) {
                    throw ValidationException::withMessages(['order' => __('An expiry date is required for :product.', ['product' => $product->name])]);
                }

                $this->stock->move(
                    $product, $user, 'in', $qty * $item->unit_factor, $order->number,
                    __('Received against :po', ['po' => $order->number]),
                    [
                        'warehouse' => $order->warehouse_id,
                        'batch_id' => $batch?->id,
                        'location_id' => $line['location_id'] ?? null,
                        'reason' => 'purchase',
                        'unit_cost' => $item->unit_cost / max(1, $item->unit_factor),
                    ]
                );

                $item->increment('received_quantity', $qty);
                $received += $qty;
            }

            if ($received === 0) {
                throw ValidationException::withMessages(['order' => __('Enter a quantity to receive.')]);
            }

            $order->load('items');
            $done = $order->items->every(fn ($i) => $i->received_quantity >= $i->quantity);
            $order->update(['status' => $done ? 'received' : 'partial']);
            ActivityLog::record('received', $order, __('Received goods for :po', ['po' => $order->number]));

            return $order;
        });
    }
}
