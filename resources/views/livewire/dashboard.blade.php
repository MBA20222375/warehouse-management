<x-page :title="__('Dashboard')">
    <x-slot name="actions">
        @can('catalog.manage')<a href="{{ route('products.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" />{{ __('Add new') }}</a>@endcan
    </x-slot>

    <div class="-mt-2">
        <p class="text-lg font-semibold text-slate-800">{{ __('Welcome, :name', ['name' => $user->name]) }}</p>
        <p class="text-sm text-slate-500">{{ __('Manage your warehouses with ease and efficiency') }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-kpi :label="__('Total products')" :value="number_format($productsCount)" :unit="__('products')" icon="cube" tone="blue" :trend="$productsTrend" :href="route('products.index')" />
        <x-kpi :label="__('Total stock')" :value="number_format($unitsTotal)" :unit="__('units')" icon="squares-plus" tone="green" :trend="$unitsTrend" />
        <x-kpi :label="__('Stock value (cost)')" :value="\App\Models\Setting::money($stockValue, false)" :unit="\App\Models\Setting::get('currency.symbol')" icon="tag" tone="purple" :trend="$valueTrend" />
        <x-kpi :label="__('Low stock alerts')" :value="$lowStockCount" :unit="__('products')" icon="exclamation-triangle" tone="amber" :sub="$expiringCount.' '.__('expiring in 30 days').' · '.$expiredCount.' '.__('already expired')" :href="route('reorder.index')" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="card p-5 xl:col-span-4 order-3 xl:order-1">
            <div class="flex items-center justify-between mb-4">
                <h3 class="card-title">{{ __('Latest alerts') }}</h3>
            </div>
            <div class="space-y-3">
                @forelse ($lowStock as $p)
                    <a href="{{ route('products.show', $p) }}" wire:navigate class="flex gap-3 rounded-lg border border-slate-100 p-3 hover:bg-slate-50">
                        <i class="mt-1.5 h-2 w-2 rounded-full bg-red-500 shrink-0"></i>
                        <div class="flex-1 text-sm">
                            <p class="font-medium text-slate-800">{{ __('Product ":name" reached the minimum level', ['name' => $p->name]) }}</p>
                            <p class="text-xs text-slate-500 mt-1">{{ __('Remaining quantity') }}: <b>{{ $p->stock }}</b> · {{ __('min') }} {{ $p->reorder_level }}</p>
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-slate-500 py-6 text-center">{{ __('All stock levels are healthy.') }}</p>
                @endforelse
            </div>
            <a href="{{ route('reorder.index') }}" wire:navigate class="block text-center text-sm link mt-4">{{ __('View all alerts') }}</a>
        </div>

        <div class="card p-5 xl:col-span-5 order-1 xl:order-2">
            <div class="flex items-center justify-between mb-2">
                <h3 class="card-title">{{ __('Stock movement (last 6 months)') }}</h3>
                <div class="flex gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-emerald-500"></i>{{ __('Total in') }}</span>
                    <span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-blue-500"></i>{{ __('Total out') }}</span>
                </div>
            </div>
            <div dir="ltr">
                {!! \App\Support\Charts::line($flow->pluck('label')->all(), [
                    ['name' => 'in', 'color' => '#10b981', 'data' => $flow->pluck('in')->all()],
                    ['name' => 'out', 'color' => '#3b82f6', 'data' => $flow->pluck('out')->all()],
                ], 560, 270) !!}
            </div>
        </div>

        <div class="card p-5 xl:col-span-3 order-2 xl:order-3">
            <h3 class="card-title mb-4">{{ __('Stock by category') }}</h3>
            <div class="flex justify-center">{!! \App\Support\Charts::donut($segments, '', '', 190, 38) !!}</div>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($segments as $s)
                    <li class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-sm" style="background: {{ $s['color'] }}"></i>{{ $s['label'] }}</span>
                        <span class="text-slate-500 text-xs">{{ $segmentsTotal ? round($s['value'] / $segmentsTotal * 100) : 0 }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="card overflow-hidden">
            <div class="px-5 py-4"><h3 class="card-title">{{ __('Latest purchases') }}</h3></div>
            <div class="overflow-x-auto"><table class="min-w-full">
                <thead><tr><th class="th">{{ __('Number') }}</th><th class="th">{{ __('Supplier') }}</th><th class="th">{{ __('Date') }}</th><th class="th">{{ __('Total') }}</th><th class="th">{{ __('Status') }}</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentPurchases as $o)
                        <tr><td class="td font-medium"><a href="{{ route('purchase-orders.show', $o) }}" wire:navigate class="link">{{ $o->number }}</a></td><td class="td">{{ $o->supplier->name }}</td><td class="td">{{ $o->created_at->format('Y-m-d') }}</td><td class="td">{{ \App\Models\Setting::money($o->total()) }}</td><td class="td"><x-status :value="$o->status" /></td></tr>
                    @empty
                        <tr><td colspan="5" class="td text-center py-6 text-slate-500">{{ __('No purchase orders yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <a href="{{ route('purchase-orders.index') }}" wire:navigate class="block text-center text-sm link py-3 border-t border-slate-100">{{ __('View all purchases') }}</a>
        </div>
        <div class="card overflow-hidden">
            <div class="px-5 py-4"><h3 class="card-title">{{ __('Latest sales') }}</h3></div>
            <div class="overflow-x-auto"><table class="min-w-full">
                <thead><tr><th class="th">{{ __('Number') }}</th><th class="th">{{ __('Customer') }}</th><th class="th">{{ __('Date') }}</th><th class="th">{{ __('Total') }}</th><th class="th">{{ __('Status') }}</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentSales as $o)
                        <tr><td class="td font-medium"><a href="{{ route('sales-orders.show', $o) }}" wire:navigate class="link">{{ $o->number }}</a></td><td class="td">{{ $o->customer->name }}</td><td class="td">{{ $o->created_at->format('Y-m-d') }}</td><td class="td">{{ \App\Models\Setting::money($o->total()) }}</td><td class="td"><x-status :value="$o->status" /></td></tr>
                    @empty
                        <tr><td colspan="5" class="td text-center py-6 text-slate-500">{{ __('No sales orders yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <a href="{{ route('sales-orders.index') }}" wire:navigate class="block text-center text-sm link py-3 border-t border-slate-100">{{ __('View all sales') }}</a>
        </div>
    </div>
</x-page>
