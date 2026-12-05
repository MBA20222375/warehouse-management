<?php

namespace App\Support;

use App\Models\PurchaseOrderItem;
use App\Models\ReturnOrder;
use App\Models\SalesOrderItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Money figures for a date range, used by the reports page. */
class ReportStats
{
    public const SALES_STATUSES = ['confirmed', 'partial', 'dispatched'];

    public const PURCHASE_STATUSES = ['ordered', 'partial', 'received'];

    public static function sales(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) SalesOrderItem::join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->whereIn('sales_orders.status', self::SALES_STATUSES)
            ->whereBetween('sales_orders.created_at', [$from, $to])
            ->sum(DB::raw('sales_order_items.quantity * sales_order_items.unit_price'));
    }

    public static function salesCost(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) SalesOrderItem::join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->join('products', 'products.id', '=', 'sales_order_items.product_id')
            ->whereIn('sales_orders.status', self::SALES_STATUSES)
            ->whereBetween('sales_orders.created_at', [$from, $to])
            ->sum(DB::raw('sales_order_items.quantity * products.cost'));
    }

    public static function purchases(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) PurchaseOrderItem::join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->whereIn('purchase_orders.status', self::PURCHASE_STATUSES)
            ->whereBetween('purchase_orders.created_at', [$from, $to])
            ->sum(DB::raw('purchase_order_items.quantity * purchase_order_items.unit_cost'));
    }

    public static function returns(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) ReturnOrder::where('status', 'completed')->whereBetween('returned_at', [$from->toDateString(), $to->toDateString()])->sum('total');
    }

    public static function profit(CarbonInterface $from, CarbonInterface $to): float
    {
        return self::sales($from, $to) - self::salesCost($from, $to);
    }

    /** Split a range into $n equal slices and run $fn on each. @return array<int, float> */
    public static function buckets(CarbonInterface $from, CarbonInterface $to, int $n, callable $fn): array
    {
        $span = max(1, $from->diffInSeconds($to));
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $a = $from->copy()->addSeconds((int) ($span * $i / $n));
            $b = $from->copy()->addSeconds((int) ($span * ($i + 1) / $n) - 1);
            $out[] = (float) $fn($a, $b);
        }

        return $out;
    }

    public static function pct(float $now, float $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }
}
