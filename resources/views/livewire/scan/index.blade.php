<x-page :title="__('Scan')" width="max-w-4xl">
    <div class="card p-6">
        <p class="text-sm text-gray-500 mb-3">{{ __('Point a barcode scanner at the box below (or type a code) and press Enter.') }}</p>
        <form wire:submit="lookup" x-data x-on:scan-done.window="$refs.scan.select()">
            <input x-ref="scan" wire:model="code" type="text" autofocus autocomplete="off" class="input text-lg !py-3" placeholder="{{ __('Scan or type a barcode / SKU...') }}">
        </form>
        @if ($notFound)
            <p class="mt-3 text-red-600 text-sm">{{ __('No product matches this barcode or SKU.') }}</p>
        @endif
    </div>

    @if ($product)
        <div class="card p-6 space-y-4">
            <div class="flex flex-wrap justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold">{{ $product->name }}</h3>
                    <p class="text-sm text-gray-500 font-mono">{{ $product->sku }} @if($product->barcode) · {{ $product->barcode }} @endif</p>
                    <p class="text-sm text-gray-500">{{ $product->category->name }}</p>
                </div>
                <div class="text-end">
                    <p class="text-3xl font-bold {{ $product->isLowStock() ? 'text-red-600' : 'text-gray-900' }}">{{ $product->stock }}</p>
                    <p class="text-xs text-gray-500">{{ $product->unitLabel() }} {{ __('in total') }}</p>
                </div>
            </div>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50"><tr><th class="th">{{ __('Warehouse') }}</th><th class="th">{{ __('Bin') }}</th><th class="th">{{ __('Batch') }}</th><th class="th">{{ __('Expiry') }}</th><th class="th text-end">{{ __('Quantity') }}</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($product->stockLevels->where('quantity', '<>', 0) as $l)
                        <tr><td class="td">{{ $l->warehouse->name }}</td><td class="td">{{ $l->location?->code ?? '—' }}</td><td class="td">{{ $l->batch?->batch_number ?? '—' }}</td><td class="td">{{ $l->batch?->expires_at?->format('Y-m-d') ?? '—' }}</td><td class="td text-end font-medium">{{ $l->quantity }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <div class="flex gap-2">
                <a href="{{ route('products.show', $product) }}" wire:navigate class="btn-secondary">{{ __('Product details') }}</a>
                @can('stock.move')<a href="{{ route('movements.index') }}" wire:navigate class="btn-primary">{{ __('Record movement') }}</a>@endcan
            </div>
        </div>
    @endif
</x-page>
