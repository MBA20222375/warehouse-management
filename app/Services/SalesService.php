<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesService
{
    public function __construct(private StockService $stock) {}

    /**
     * Dispatch goods for a sales order (partial dispatch allowed).
     *
     * @param array<int, array{item_id: int, quantity: int}> $lines
     */
    public function dispatch(SalesOrder $order, User $user, array $lines): SalesOrder
    {
        if (! $order->isDispatchable()) {
            throw ValidationException::withMessages(['order' => __('This order cannot be dispatched in its current status.')]);
        }

        return DB::transaction(function () use ($order, $user, $lines) {
            $order->load('items.product');
            $sent = 0;

            foreach ($lines as $line) {
                $qty = (int) ($line['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $item = $order->items->firstWhere('id', $line['item_id']);
                if (! $item || $qty > $item->remaining()) {
                    throw ValidationException::withMessages(['order' => __('Cannot dispatch more than the remaining quantity.')]);
                }

                $this->stock->move(
                    $item->product, $user, 'out', $qty * $item->unit_factor, $order->number,
                    __('Dispatched for :so', ['so' => $order->number]),
                    ['warehouse' => $order->warehouse_id, 'reason' => 'sale', 'unit_cost' => $item->product->cost]
                );

                $item->increment('dispatched_quantity', $qty);
                $sent += $qty;
            }

            if ($sent === 0) {
                throw ValidationException::withMessages(['order' => __('Enter a quantity to dispatch.')]);
            }

            $order->load('items');
            $done = $order->items->every(fn ($i) => $i->dispatched_quantity >= $i->quantity);
            $order->update(['status' => $done ? 'dispatched' : 'partial']);
            ActivityLog::record('dispatched', $order, __('Dispatched goods for :so', ['so' => $order->number]));

            return $order;
        });
    }
}
