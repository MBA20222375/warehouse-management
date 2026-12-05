<?php

namespace App\Livewire\Reports;

use App\Models\Product;
use App\Support\ReportStats as R;
use App\Support\Reports;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $period = 'month'; // month, last_month, quarter, year, custom

    public string $from = '';

    public string $to = '';

    public string $reportType = '';

    public int $perPage = 5;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        $this->applyPeriod();
    }

    public function updatedPeriod(): void
    {
        $this->applyPeriod();
    }

    private function applyPeriod(): void
    {
        [$from, $to] = match ($this->period) {
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'quarter' => [now()->startOfQuarter(), now()],
            'year' => [now()->startOfYear(), now()],
            'custom' => [Carbon::parse($this->from ?: now()->startOfMonth()), Carbon::parse($this->to ?: now())],
            default => [now()->startOfMonth(), now()],
        };
        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function applyFilters(): void
    {
        $this->period = 'custom';
        $this->resetPage();
    }

    public function updatedReportType(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $from = Carbon::parse($this->from ?: now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($this->to ?: now())->endOfDay();
        $days = max(1, $from->diffInDays($to) + 1);
        $prevFrom = $from->copy()->subDays($days);
        $prevTo = $from->copy()->subSecond();

        $kpi = function (string $key, callable $fn, string $color, string $icon, string $tone, string $label) use ($from, $to, $prevFrom, $prevTo) {
            $now = $fn($from, $to);

            return [
                'key' => $key, 'label' => $label, 'value' => $now, 'trend' => R::pct($now, $fn($prevFrom, $prevTo)),
                'spark' => R::buckets($from, $to, 10, $fn), 'color' => $color, 'icon' => $icon, 'tone' => $tone,
            ];
        };

        $kpis = [
            $kpi('sales', fn ($a, $b) => R::sales($a, $b), '#10b981', 'shopping-cart', 'green', __('Total sales')),
            $kpi('purchases', fn ($a, $b) => R::purchases($a, $b), '#3b82f6', 'shopping-bag', 'blue', __('Total purchases')),
            $kpi('profit', fn ($a, $b) => R::profit($a, $b), '#8b5cf6', 'banknotes', 'purple', __('Net profit')),
            $kpi('returns', fn ($a, $b) => R::returns($a, $b), '#f97316', 'arrow-uturn-left', 'orange', __('Total returns')),
        ];
        $stockValue = (float) Product::select(DB::raw('COALESCE(SUM(stock * cost), 0) as v'))->value('v');
        // Stock value at the end of each slice, rebuilt from the movements recorded after that moment.
        $valueAt = function ($a, $b) use ($stockValue) {
            $after = DB::table('stock_movements')->join('products', 'products.id', '=', 'stock_movements.product_id')
                ->where('stock_movements.created_at', '>', $b)
                ->selectRaw("COALESCE(SUM(CASE WHEN stock_movements.type = 'in' THEN stock_movements.quantity ELSE -stock_movements.quantity END * products.cost), 0) as v")->value('v');

            return $stockValue - (float) $after;
        };

        // Sales vs purchases across the selected range.
        $points = min(12, max(4, $days));
        $labels = [];
        for ($i = 0; $i < $points; $i++) {
            $labels[] = $from->copy()->addSeconds((int) ($from->diffInSeconds($to) * $i / max(1, $points - 1)))->format('m-d');
        }

        // Sales by category for the range.
        $byCategory = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->join('products', 'products.id', '=', 'sales_order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('sales_orders.status', R::SALES_STATUSES)->whereBetween('sales_orders.created_at', [$from, $to])
            ->groupBy('categories.name')->select('categories.name', DB::raw('SUM(sales_order_items.quantity * sales_order_items.unit_price) as v'))
            ->orderByDesc('v')->get();
        $top = $byCategory->take(4)->map(fn ($r) => ['label' => $r->name, 'value' => (float) $r->v]);
        $rest = (float) $byCategory->slice(4)->sum('v');
        $segments = ($rest > 0 ? $top->push(['label' => __('Other'), 'value' => $rest]) : $top)->values()
            ->map(fn ($s, $i) => $s + ['color' => \App\Support\Charts::COLORS[$i % 7]])->all();

        // Profit for the last 6 months.
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i));

        $types = collect(Reports::types())->when($this->reportType !== '', fn ($c) => $c->only($this->reportType));
        $descriptions = Reports::descriptions();
        $list = $types->map(fn ($title, $slug) => ['slug' => $slug, 'title' => $title, 'description' => $descriptions[$slug]])->values();
        $page = $this->getPage();
        $paged = new \Illuminate\Pagination\LengthAwarePaginator($list->forPage($page, $this->perPage)->values(), $list->count(), $this->perPage, $page, ['path' => request()->url()]);

        return view('livewire.reports.index', [
            'kpis' => $kpis,
            'stockValue' => $stockValue,
            'stockSpark' => R::buckets($from, $to, 10, $valueAt),
            'stockTrend' => R::pct($stockValue, $valueAt($prevFrom, $from->copy()->subSecond())),
            'labels' => $labels,
            'salesSeries' => R::buckets($from, $to, $points, fn ($a, $b) => R::sales($a, $b)),
            'purchaseSeries' => R::buckets($from, $to, $points, fn ($a, $b) => R::purchases($a, $b)),
            'segments' => $segments,
            'segmentsTotal' => array_sum(array_column($segments, 'value')),
            'monthLabels' => $months->map(fn ($m) => $m->translatedFormat('M'))->all(),
            'monthProfit' => $months->map(fn ($m) => R::profit($m, $m->copy()->endOfMonth()))->all(),
            'reports' => $paged,
            'types' => Reports::types(),
            'canExport' => auth()->user()->can('reports.export'),
            'query' => http_build_query(['from' => $this->from, 'to' => $this->to]),
        ]);
    }
}
