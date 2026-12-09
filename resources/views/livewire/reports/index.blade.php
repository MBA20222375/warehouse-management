@php $m = fn ($v) => \App\Models\Setting::money($v, false); $cur = \App\Models\Setting::get('currency.symbol'); @endphp
<x-page :title="__('Reports')">
    <x-slot name="actions">
        <div class="hidden sm:flex items-center gap-2 text-sm text-slate-500 card px-3 py-2"><x-icon name="calendar-days" class="h-4 w-4" />{{ __('From') }} {{ $from }} {{ __('to') }} {{ $to }}</div>
        @if ($canExport)<a href="{{ route('reports.export', [$reportType ?: 'sales', 'csv']) }}?{{ $query }}" class="btn-primary"><x-icon name="arrow-down-tray" class="h-4 w-4" />{{ __('Export report') }}</a>@endif
    </x-slot>

    <div class="grid grid-cols-1 xl:grid-cols-[1fr_270px] gap-4 items-start">
        {{-- Filters (left in RTL) --}}
        <div class="card p-5 xl:order-2">
            <h3 class="card-title mb-4">{{ __('Report filters') }}</h3>
            <div class="space-y-3">
                <div><label class="label">{{ __('Report type') }}</label>
                    <select wire:model.live="reportType" class="input"><option value="">{{ __('All reports') }}</option>@foreach ($types as $slug => $t)<option value="{{ $slug }}">{{ __($t) }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('Period') }}</label>
                    <select wire:model.live="period" class="input">
                        <option value="month">{{ __('This month') }}</option><option value="last_month">{{ __('Last month') }}</option>
                        <option value="quarter">{{ __('This quarter') }}</option><option value="year">{{ __('This year') }}</option><option value="custom">{{ __('Custom range') }}</option>
                    </select></div>
                <div><label class="label">{{ __('From date') }}</label><input wire:model="from" type="date" class="input"></div>
                <div><label class="label">{{ __('To date') }}</label><input wire:model="to" type="date" class="input"></div>
                <button wire:click="applyFilters" class="btn-primary w-full"><x-icon name="funnel" class="h-4 w-4" />{{ __('Apply filters') }}</button>
            </div>
        </div>

        {{-- Summary --}}
        <div class="card p-5 xl:order-1">
            <h3 class="card-title mb-4">{{ __('General summary') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="rounded-xl border border-slate-100 p-3">
                    <div class="flex items-start justify-between"><div><p class="text-xs text-slate-500">{{ __('Current stock value') }}</p><p class="text-xl font-bold text-teal-600 mt-1">{{ $m($stockValue) }}</p><p class="text-[11px] text-slate-400">{{ $cur }}</p></div><span class="grid place-items-center h-9 w-9 rounded-lg bg-teal-50 text-teal-600"><x-icon name="cube" class="h-5 w-5" /></span></div>
                    <p class="text-[11px] mt-2 {{ ($stockTrend ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-500' }}">@if ($stockTrend === null)<span class="text-slate-400">—</span>@else {{ $stockTrend >= 0 ? '+' : '' }}{{ $stockTrend }}% @endif <span class="text-slate-400">{{ __('vs previous period') }}</span></p>
                    <div class="mt-1" dir="ltr">{!! \App\Support\Charts::sparkline($stockSpark, '#14b8a6') !!}</div>
                </div>
                @foreach ($kpis as $k)
                    <div class="rounded-xl border border-slate-100 p-3">
                        <div class="flex items-start justify-between">
                            <div><p class="text-xs text-slate-500">{{ $k['label'] }}</p><p class="text-xl font-bold mt-1" style="color: {{ $k['color'] }}">{{ $m($k['value']) }}</p><p class="text-[11px] text-slate-400">{{ $cur }}</p></div>
                            <span class="grid place-items-center h-9 w-9 rounded-lg {{ ['green' => 'bg-emerald-50 text-emerald-600', 'blue' => 'bg-blue-50 text-blue-600', 'purple' => 'bg-purple-50 text-purple-600', 'orange' => 'bg-orange-50 text-orange-500'][$k['tone']] }}"><x-icon :name="$k['icon']" class="h-5 w-5" /></span>
                        </div>
                        <p class="text-[11px] mt-2 {{ ($k['trend'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-500' }}">@if ($k['trend'] === null)<span class="text-slate-400">—</span>@else {{ $k['trend'] >= 0 ? '+' : '' }}{{ $k['trend'] }}% @endif <span class="text-slate-400">{{ __('vs previous period') }}</span></p>
                        <div class="mt-1" dir="ltr">{!! \App\Support\Charts::sparkline($k['spark'], $k['color']) !!}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="card p-5">
            <h3 class="card-title mb-3">{{ __('Net profit (last 6 months)') }}</h3>
            <div dir="ltr">{!! \App\Support\Charts::bars($monthLabels, $monthProfit, 420, 260) !!}</div>
        </div>
        <div class="card p-5">
            <div class="flex items-center justify-between"><h3 class="card-title">{{ __('Sales and purchases') }}</h3>
                <div class="flex gap-3 text-xs text-slate-500"><span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-emerald-500"></i>{{ __('Sales') }}</span><span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-blue-500"></i>{{ __('Purchases') }}</span></div></div>
            <div dir="ltr">{!! \App\Support\Charts::line($labels, [['color' => '#10b981', 'data' => $salesSeries], ['color' => '#3b82f6', 'data' => $purchaseSeries]], 420, 260, false) !!}</div>
        </div>
        <div class="card p-5">
            <h3 class="card-title mb-3">{{ __('Sales by category') }}</h3>
            <div class="flex items-center gap-4">
                <ul class="space-y-2.5 text-xs flex-1">
                    @foreach ($segments as $s)
                        <li class="flex items-center justify-between gap-2"><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-sm" style="background: {{ $s['color'] }}"></i>{{ $s['label'] }}</span><span class="text-slate-500">{{ $segmentsTotal ? round($s['value'] / $segmentsTotal * 100) : 0 }}%</span></li>
                    @endforeach
                    @if (! $segments)<li class="text-slate-400">{{ __('No sales in this period.') }}</li>@endif
                </ul>
                <div>{!! \App\Support\Charts::donut($segments, $m($segmentsTotal), $cur, 170, 30) !!}</div>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4"><h3 class="card-title">{{ __('Available reports') }}</h3></div>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead><tr><th class="th">#</th><th class="th">{{ __('Report') }}</th><th class="th">{{ __('Description') }}</th><th class="th">{{ __('Last updated') }}</th><th class="th text-end">{{ __('Actions') }}</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($reports as $r)
                        <tr wire:key="rep-{{ $r['slug'] }}" class="hover:bg-slate-50/60">
                            <td class="td text-slate-400">{{ $reports->firstItem() + $loop->index }}</td>
                            <td class="td font-medium text-slate-800"><a href="{{ route('reports.show', $r['slug']) }}?{{ $query }}" wire:navigate class="hover:text-indigo-600">{{ __($r['title']) }}</a></td>
                            <td class="td text-slate-500">{{ __($r['description']) }}</td>
                            <td class="td whitespace-nowrap text-slate-500">{{ now()->format('Y-m-d H:i') }}</td>
                            <td class="td"><x-row-actions>
                                <a href="{{ route('reports.show', $r['slug']) }}" wire:navigate class="icon-btn" title="{{ __('View') }}"><x-icon name="eye" class="h-4 w-4" /></a>
                                @if ($canExport)
                                    <a href="{{ route('reports.export', [$r['slug'], 'csv']) }}?{{ $query }}" class="icon-btn" title="CSV"><x-icon name="arrow-down-tray" class="h-4 w-4" /></a>
                                    <a href="{{ route('reports.export', [$r['slug'], 'pdf']) }}?{{ $query }}" class="icon-btn" title="PDF"><x-icon name="document-text" class="h-4 w-4" /></a>
                                @endif
                            </x-row-actions></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $reports->links() }}
    </div>
</x-page>
