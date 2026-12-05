<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\ReturnItem;
use App\Models\ReturnOrder;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sales returns bring stock back in; purchase returns send stock back to the supplier.
 * A return is created as "pending" and does nothing to stock until it is processed.
 * Settlement is either a refund (money back) or a credit note added to the party's credit balance.
 */
class ReturnService
{
    public function __construct(private StockService $stock) {}

    /** Quantity of an order line that can still be returned (counts pending and completed returns). */
    public function returnable(string $type, int $itemId): int
    {
        if ($type === 'sales') {
            $item = \App\Models\SalesOrderItem::findOrFail($itemId);
            $base = $item->dispatched_quantity;
            $column = 'sales_order_item_id';
        } else {
            $item = \App\Models\PurchaseOrderItem::findOrFail($itemId);
            $base = $item->received_quantity;
            $column = 'purchase_order_item_id';
        }

        $used = ReturnItem::where($column, $itemId)
            ->whereHas('returnOrder', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->sum('quantity');

        return max(0, (int) $base - (int) $used);
    }

    /**
     * @param array{type: string, order_id: int, settlement: string, reason?: ?string, notes?: ?string, returned_at?: ?string} $data
     * @param array<int, array{item_id: int, quantity: int, batch_id?: ?int}> $lines
     */
    public function create(User $user, array $data, array $lines): ReturnOrder
    {
        $type = $data['type'];
        $order = $type === 'sales' ? SalesOrder::with('items')->findOrFail($data['order_id']) : PurchaseOrder::with('items')->findOrFail($data['order_id']);

        if (! in_array($data['settlement'], ['refund', 'credit'], true)) {
            throw ValidationException::withMessages(['settlement' => __('Choose how the return is settled.')]);
        }

        return DB::transaction(function () use ($user, $data, $lines, $type, $order) {
            $return = ReturnOrder::create([
                'number' => DocumentNumber::next('RET', ReturnOrder::class),
                'type' => $type,
                'sales_order_id' => $type === 'sales' ? $order->id : null,
                'purchase_order_id' => $type === 'purchase' ? $order->id : null,
                'customer_id' => $type === 'sales' ? $order->customer_id : null,
                'supplier_id' => $type === 'purchase' ? $order->supplier_id : null,
                'warehouse_id' => $order->warehouse_id,
                'user_id' => $user->id,
                'status' => 'pending',
                'settlement' => $data['settlement'],
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'returned_at' => $data['returned_at'] ?: today()->toDateString(),
            ]);

            $total = 0;
            $count = 0;

            foreach ($lines as $line) {
                $qty = (int) ($line['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $item = $order->items->firstWhere('id', $line['item_id']);
                if (! $item) {
                    throw ValidationException::withMessages(['items' => __('Unknown order line.')]);
                }
                if ($qty > $this->returnable($type, $item->id)) {
                    throw ValidationException::withMessages(['items' => __('Cannot return more than was :verb.', ['verb' => $type === 'sales' ? __('dispatched') : __('received')])]);
                }

                $price = $type === 'sales' ? $item->unit_price : $item->unit_cost;
                $return->items()->create([
                    'sales_order_item_id' => $type === 'sales' ? $item->id : null,
                    'purchase_order_item_id' => $type === 'purchase' ? $item->id : null,
                    'product_id' => $item->product_id,
                    'batch_id' => $line['batch_id'] ?? null,
                    'quantity' => $qty,
                    'unit_factor' => $item->unit_factor,
                    'unit_price' => $price,
                ]);
                $total += $qty * $price;
                $count++;
            }

            if ($count === 0) {
                throw ValidationException::withMessages(['items' => __('Enter a quantity to return.')]);
            }

            $return->update(['total' => $total]);

            return $return;
        });
    }

    /** Move the stock and settle the money side. */
    public function process(ReturnOrder $return, User $user): ReturnOrder
    {
        if (! $return->isPending()) {
            throw ValidationException::withMessages(['return' => __('Only pending returns can be processed.')]);
        }

        return DB::transaction(function () use ($return, $user) {
            $return->load('items.product');

            foreach ($return->items as $item) {
                $qty = $item->quantity * $item->unit_factor;
                $product = $item->product;

                if ($return->isSales()) {
                    if ($product->track_batches && ! $item->batch_id) {
                        throw ValidationException::withMessages(['return' => __('A batch is required for :product.', ['product' => $product->name])]);
                    }
                    $this->stock->move($product, $user, 'in', $qty, $return->number, __('Sales return :number', ['number' => $return->number]), [
                        'warehouse' => $return->warehouse_id, 'batch_id' => $item->batch_id, 'reason' => 'sales_return', 'unit_cost' => $product->cost,
                    ]);
                } else {
                    $this->stock->move($product, $user, 'out', $qty, $return->number, __('Purchase return :number', ['number' => $return->number]), [
                        'warehouse' => $return->warehouse_id, 'batch_id' => $item->batch_id, 'reason' => 'purchase_return', 'unit_cost' => $item->unit_price / max(1, $item->unit_factor),
                    ]);
                }
            }

            if ($return->settlement === 'credit') {
                $party = $return->isSales() ? Customer::find($return->customer_id) : Supplier::find($return->supplier_id);
                $party?->increment('credit_balance', (float) $return->total);
            }

            $return->update(['status' => 'completed', 'processed_at' => now()]);
            ActivityLog::record('processed', $return, __('Processed return :number', ['number' => $return->number]));

            return $return;
        });
    }

    public function cancel(ReturnOrder $return): ReturnOrder
    {
        if (! $return->isPending()) {
            throw ValidationException::withMessages(['return' => __('Only pending returns can be cancelled.')]);
        }

        $return->update(['status' => 'cancelled']);
        ActivityLog::record('cancelled', $return, __('Cancelled return :number', ['number' => $return->number]));

        return $return;
    }
}
