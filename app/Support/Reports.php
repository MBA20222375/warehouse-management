<?php

namespace App\Support;

use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Builds report data as plain headings + rows so the same result can be
 * rendered on screen, exported as CSV and rendered to PDF.
 */
class Reports
{
    public const MAX_ROWS = 5000;

    public static function types(): array
    {
        return [
            'valuation' => 'Stock valuation',
            'movements' => 'Movement history',
            'low-stock' => 'Low stock',
            'expiry' => 'Expiry',
            'sales' => 'Sales summary',
            'purchases' => 'Purchases summary',
            'returns' => 'Returns summary',
        ];
    }

    public static function descriptions(): array
    {
        return [
            'valuation' => 'Quantity and value (at cost) of every product, per warehouse or in total.',
            'movements' => 'Every stock in/out with date, reason, batch and user. Filter by date and warehouse.',
            'low-stock' => 'Products at or below their reorder level and how many are missing.',
            'expiry' => 'Batches in stock that are expired or expire soon.',
            'sales' => 'Every sales order in the period with customer, status and total.',
            'purchases' => 'Every purchase order in the period with supplier, status and total.',
            'returns' => 'Sales and purchase returns in the period with settlement and total.',
        ];
    }

    /** @return array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>, footer: ?array<int, mixed>} */
    public static function build(string $type, array $f = []): array
    {
        return match ($type) {
            'valuation' => self::valuation($f),
            'movements' => self::movements($f),
            'low-stock' => self::lowStock($f),
            'expiry' => self::expiry($f),
            'sales' => self::sales($f),
            'purchases' => self::purchases($f),
            'returns' => self::returns($f),
            default => abort(404),
        };
    }

    private static function valuation(array $f): array
    {
        $wh = $f['warehouse_id'] ?? null;

        $qty = StockLevel::query()
            ->when($wh, fn ($q) => $q->where('warehouse_id', $wh))
            ->groupBy('product_id')->select('product_id', DB::raw('SUM(quantity) as qty'))->pluck('qty', 'product_id');

        $total = 0;
        $totalQty = 0;
        $rows = Product::with('category')->orderBy('name')->get()->map(function ($p) use ($qty, &$total, &$totalQty) {
            $q = (int) ($qty[$p->id] ?? 0);
            if ($q === 0) {
                return null;
            }
            $value = $q * (float) $p->cost;
            $total += $value;
            $totalQty += $q;

            return [$p->sku, $p->name, $p->category->name, $q, number_format((float) $p->cost, 2), number_format($value, 2)];
        })->filter()->values()->all();

        return [
            'title' => __('Stock valuation'),
            'headings' => [__('SKU'), __('Product'), __('Category'), __('Quantity'), __('Unit cost'), __('Value')],
            'rows' => $rows,
            'footer' => [__('Total'), '', '', $totalQty, '', number_format($total, 2)],
        ];
    }

    private static function movements(array $f): array
    {
        $rows = StockMovement::with(['product', 'warehouse', 'batch', 'user'])
            ->when($f['warehouse_id'] ?? null, fn ($q, $w) => $q->where('warehouse_id', $w))
            ->when($f['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->latest()->latest('id')->limit(self::MAX_ROWS)->get()
            ->map(fn ($m) => [
                $m->created_at->format('Y-m-d H:i'), $m->product->sku, $m->product->name, $m->warehouse?->name,
                __(strtoupper($m->type) === 'IN' ? 'In' : 'Out'), $m->quantity, __(ucfirst($m->reason)),
                $m->batch?->batch_number, $m->reference, $m->user->name,
            ])->all();

        return [
            'title' => __('Movement history'),
            'headings' => [__('Date'), __('SKU'), __('Product'), __('Warehouse'), __('Type'), __('Qty'), __('Reason'), __('Batch'), __('Reference'), __('User')],
            'rows' => $rows,
            'footer' => null,
        ];
    }

    private static function lowStock(array $f): array
    {
        $rows = Product::with('supplier')->lowStock()->where('is_active', true)->orderBy('name')->get()
            ->map(fn ($p) => [$p->sku, $p->name, $p->supplier?->name, $p->stock, $p->reorder_level, max(0, $p->reorder_level - $p->stock + 1)])->all();

        return [
            'title' => __('Low stock'),
            'headings' => [__('SKU'), __('Product'), __('Supplier'), __('On hand'), __('Reorder level'), __('Shortfall')],
            'rows' => $rows,
            'footer' => null,
        ];
    }

    private static function expiry(array $f): array
    {
        $days = (int) ($f['days'] ?? 30);

        $rows = StockLevel::with(['product', 'batch', 'warehouse'])
            ->where('quantity', '>', 0)
            ->whereHas('batch', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', today()->addDays($days)))
            ->when($f['warehouse_id'] ?? null, fn ($q, $w) => $q->where('warehouse_id', $w))
            ->get()
            ->sortBy(fn ($l) => $l->batch->expires_at)
            ->map(function ($l) {
                $left = (int) today()->diffInDays($l->batch->expires_at, false);

                return [$l->product->sku, $l->product->name, $l->batch->batch_number, $l->warehouse->name, $l->quantity,
                    $l->batch->expires_at->format('Y-m-d'), $left, $left < 0 ? __('Expired') : __('Expiring soon')];
            })->values()->all();

        return [
            'title' => __('Expiry'),
            'headings' => [__('SKU'), __('Product'), __('Batch'), __('Warehouse'), __('Quantity'), __('Expires'), __('Days left'), __('Status')],
            'rows' => $rows,
            'footer' => null,
        ];
    }

    private static function range(array $f): array
    {
        return [
            ($f['from'] ?? null) ? \Illuminate\Support\Carbon::parse($f['from'])->startOfDay() : now()->startOfYear(),
            ($f['to'] ?? null) ? \Illuminate\Support\Carbon::parse($f['to'])->endOfDay() : now()->endOfDay(),
        ];
    }

    private static function sales(array $f): array
    {
        [$from, $to] = self::range($f);
        $orders = \App\Models\SalesOrder::with(['customer', 'items'])->whereBetween('created_at', [$from, $to])->latest()->limit(self::MAX_ROWS)->get();
        $total = 0;
        $rows = $orders->map(function ($o) use (&$total) {
            if (in_array($o->status, ReportStats::SALES_STATUSES, true)) {
                $total += $o->total();
            }

            return [$o->number, $o->created_at->format('Y-m-d'), $o->customer->name, __(ucfirst($o->status)), $o->items->count(), number_format($o->total(), 2)];
        })->all();

        return [
            'title' => __('Sales summary'),
            'headings' => [__('Number'), __('Date'), __('Customer'), __('Status'), __('Items'), __('Total')],
            'rows' => $rows,
            'footer' => [__('Total (excluding drafts and cancelled)'), '', '', '', '', number_format($total, 2)],
        ];
    }

    private static function purchases(array $f): array
    {
        [$from, $to] = self::range($f);
        $orders = \App\Models\PurchaseOrder::with(['supplier', 'items'])->whereBetween('created_at', [$from, $to])->latest()->limit(self::MAX_ROWS)->get();
        $total = 0;
        $rows = $orders->map(function ($o) use (&$total) {
            if (in_array($o->status, ReportStats::PURCHASE_STATUSES, true)) {
                $total += $o->total();
            }

            return [$o->number, $o->created_at->format('Y-m-d'), $o->supplier->name, __(ucfirst($o->status)), $o->items->count(), number_format($o->total(), 2)];
        })->all();

        return [
            'title' => __('Purchases summary'),
            'headings' => [__('Number'), __('Date'), __('Supplier'), __('Status'), __('Items'), __('Total')],
            'rows' => $rows,
            'footer' => [__('Total (excluding drafts and cancelled)'), '', '', '', '', number_format($total, 2)],
        ];
    }

    private static function returns(array $f): array
    {
        [$from, $to] = self::range($f);
        $returns = \App\Models\ReturnOrder::with(['customer', 'supplier'])->whereBetween('returned_at', [$from->toDateString(), $to->toDateString()])->latest('returned_at')->limit(self::MAX_ROWS)->get();
        $total = 0;
        $rows = $returns->map(function ($r) use (&$total) {
            if ($r->status === 'completed') {
                $total += (float) $r->total;
            }

            return [$r->number, $r->returned_at->format('Y-m-d'), $r->isSales() ? __('Sales return') : __('Purchase return'), $r->partyName(),
                $r->settlement === 'credit' ? __('Credit note') : __('Refund'), __(ucfirst($r->status)), number_format((float) $r->total, 2)];
        })->all();

        return [
            'title' => __('Returns summary'),
            'headings' => [__('Number'), __('Date'), __('Type'), __('Customer / Supplier'), __('Settlement'), __('Status'), __('Total')],
            'rows' => $rows,
            'footer' => [__('Total completed'), '', '', '', '', '', number_format($total, 2)],
        ];
    }
}
