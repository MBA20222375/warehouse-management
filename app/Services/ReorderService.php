<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReorderService
{
    /**
     * Products at or below their reorder level, with a suggested order quantity
     * that tops stock (including goods already on order) back up to the target.
     *
     * @return Collection<int, array{product: Product, on_hand: int, incoming: int, suggested: int}>
     */
    public function suggestions(): Collection
    {
        $incoming = PurchaseOrderItem::query()
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->whereIn('purchase_orders.status', ['ordered', 'partial'])
            ->groupBy('purchase_order_items.product_id')
            ->selectRaw('purchase_order_items.product_id, SUM((quantity - received_quantity) * unit_factor) as qty')
            ->pluck('qty', 'product_id');

        return Product::query()->with(['supplier', 'category'])
            ->where('is_active', true)
            ->lowStock()
            ->orderBy('name')
            ->get()
            ->map(function (Product $p) use ($incoming) {
                $inc = (int) ($incoming[$p->id] ?? 0);
                $target = $p->reorder_quantity > 0 ? $p->reorder_quantity : max($p->reorder_level * 2, 1);
                $suggested = max(0, $target - $p->stock - $inc);

                return ['product' => $p, 'on_hand' => $p->stock, 'incoming' => $inc, 'suggested' => $suggested];
            })
            ->filter(fn ($row) => $row['suggested'] > 0)
            ->values();
    }

    /** Create one draft purchase order per supplier from the current suggestions. */
    public function createDrafts(User $user, ?Warehouse $warehouse = null): Collection
    {
        $warehouse ??= Warehouse::default();

        return DB::transaction(function () use ($user, $warehouse) {
            return $this->suggestions()
                ->filter(fn ($row) => $row['product']->supplier_id)
                ->groupBy(fn ($row) => $row['product']->supplier_id)
                ->map(function ($rows, $supplierId) use ($user, $warehouse) {
                    $po = PurchaseOrder::create([
                        'number' => DocumentNumber::next('PO', PurchaseOrder::class),
                        'supplier_id' => $supplierId,
                        'warehouse_id' => $warehouse->id,
                        'user_id' => $user->id,
                        'status' => 'draft',
                        'notes' => __('Created from reorder suggestions'),
                    ]);

                    foreach ($rows as $row) {
                        $po->items()->create([
                            'product_id' => $row['product']->id,
                            'quantity' => $row['suggested'],
                            'unit_cost' => $row['product']->cost,
                        ]);
                    }

                    return $po;
                })->values();
        });
    }
}
