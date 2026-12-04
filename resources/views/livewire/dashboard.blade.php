<x-page :title="__('Dashboard')">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card p-5"><p class="text-sm text-gray-500">{{ __('Products') }}</p><p class="text-2xl font-bold">{{ $productsCount }}</p><p class="text-xs text-gray-400">{{ $warehousesCount }} {{ __('warehouses') }}</p></div>
        <div class="card p-5"><p class="text-sm text-gray-500">{{ __('Stock value (cost)') }}</p><p class="text-2xl font-bold">{{ number_format((float) $stockValue, 2) }}</p></div>
        <a href="{{ route('reorder.index') }}" wire:navigate class="card p-5 {{ $lowStockCount > 0 ? 'ring-2 ring-red-300' : '' }}"><p class="text-sm text-gray-500">{{ __('Low stock alerts') }}</p><p class="text-2xl font-bold {{ $lowStockCount > 0 ? 'text-red-600' : '' }}">{{ $lowStockCount }}</p></a>
        <div class="card p-5 {{ $expiredCount ? 'ring-2 ring-amber-300' : '' }}"><p class="text-sm text-gray-500">{{ __('Expiring in 30 days') }}</p><p class="text-2xl font-bold text-amber-600">{{ $expiringCount }}</p><p class="text-xs text-red-500">{{ $expiredCount }} {{ __('already expired') }}</p></div>
        <a href="{{ route('purchase-orders.index') }}" wire:navigate class="card p-5"><p class="text-sm text-gray-500">{{ __('Open purchase orders') }}</p><p class="text-2xl font-bold">{{ $openPurchases }}</p></a>
        <a href="{{ route('sales-orders.index') }}" wire:navigate class="card p-5"><p class="text-sm text-gray-500">{{ __('Open sales orders') }}</p><p class="text-2xl font-bold">{{ $openSales }}</p></a>
        <div class="card p-5 col-span-2">
            <p class="text-sm text-gray-500 mb-2">{{ __('Units per warehouse') }}</p>
            <div class="flex flex-wrap gap-x-6 gap-y-1">@foreach ($warehouses as $w)<span class="text-sm"><b>{{ number_format($w['units']) }}</b> <span class="text-gray-500">{{ $w['name'] }}</span></span>@endforeach</div>
        </div>
    </div>

    <div class="card p-5">
        <div class="flex justify-between items-center mb-3">
            <p class="font-semibold">{{ __('Stock movement, last 14 days') }}</p>
            <div class="flex gap-4 text-xs"><span class="flex items-center gap-1"><i class="inline-block h-2.5 w-2.5 rounded bg-green-500"></i>{{ __('In') }}</span><span class="flex items-center gap-1"><i class="inline-block h-2.5 w-2.5 rounded bg-orange-400"></i>{{ __('Out') }}</span></div>
        </div>
        <div class="flex items-end gap-2 h-36" dir="ltr">
            @foreach ($chart as $c)
                <div class="flex-1 flex flex-col items-center justify-end h-full" title="{{ $c['day'] }}: +{{ $c['in'] }} / -{{ $c['out'] }}">
                    <div class="flex items-end gap-0.5 w-full justify-center h-full">
                        <div class="w-1/3 bg-green-500 rounded-t" style="height: {{ $c['in'] / $chartMax * 100 }}%"></div>
                        <div class="w-1/3 bg-orange-400 rounded-t" style="height: {{ $c['out'] / $chartMax * 100 }}%"></div>
                    </div>
                    <span class="text-[10px] text-gray-400 mt-1">{{ $c['day'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card overflow-hidden">
            <div class="px-5 py-3 border-b font-semibold flex justify-between items-center"><span>{{ __('Low stock') }}</span><a href="{{ route('reorder.index') }}" wire:navigate class="text-sm link font-normal">{{ __('Reorder suggestions') }}</a></div>
            <table class="min-w-full"><tbody class="divide-y divide-gray-100">
                @forelse ($lowStock as $p)
                    <tr><td class="td font-medium"><a href="{{ route('products.show', $p) }}" wire:navigate class="link">{{ $p->name }}</a></td><td class="td">{{ $p->category->name }}</td><td class="td text-end"><span class="badge bg-red-100 text-red-700">{{ $p->stock }} / {{ __('min') }} {{ $p->reorder_level }}</span></td></tr>
                @empty
                    <tr><td class="td text-center text-gray-500 py-6">{{ __('All stock levels are healthy.') }}</td></tr>
                @endforelse
            </tbody></table>
        </div>
        <div class="card overflow-hidden">
            <div class="px-5 py-3 border-b font-semibold flex justify-between items-center"><span>{{ __('Recent movements') }}</span><a href="{{ route('movements.index') }}" wire:navigate class="text-sm link font-normal">{{ __('All movements') }}</a></div>
            <table class="min-w-full"><tbody class="divide-y divide-gray-100">
                @forelse ($recentMovements as $m)
                    <tr><td class="td text-gray-500">{{ $m->created_at->format('m-d H:i') }}</td><td class="td font-medium">{{ $m->product->name }}</td><td class="td text-gray-500">{{ $m->warehouse?->code }}</td><td class="td"><x-status :value="$m->type" /></td><td class="td text-end">{{ $m->quantity }}</td></tr>
                @empty
                    <tr><td class="td text-center text-gray-500 py-6">{{ __('No movements yet.') }}</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </div>
</x-page>
