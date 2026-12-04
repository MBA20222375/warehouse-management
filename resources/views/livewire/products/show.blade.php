<x-page :title="$product->name" width="max-w-6xl">
    <x-slot name="actions">
        <a href="{{ route('labels.index', ['ids' => $product->id]) }}" wire:navigate class="btn-secondary">{{ __('Print label') }}</a>
        @can('catalog.manage')<a href="{{ route('products.edit', $product) }}" wire:navigate class="btn-primary">{{ __('Edit') }}</a>@endcan
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="card p-5 md:col-span-2 grid grid-cols-2 gap-4 text-sm">
            <div><p class="text-gray-500">{{ __('SKU') }}</p><p class="font-mono font-medium">{{ $product->sku }}</p></div>
            <div><p class="text-gray-500">{{ __('Category') }}</p><p class="font-medium">{{ $product->category->name }}</p></div>
            <div><p class="text-gray-500">{{ __('Total stock') }}</p><p class="font-medium text-lg {{ $product->isLowStock() ? 'text-red-600' : '' }}">{{ $product->stock }} {{ $product->unitLabel() }}</p></div>
            <div><p class="text-gray-500">{{ __('Reorder level') }}</p><p class="font-medium">{{ $product->reorder_level }}</p></div>
            <div><p class="text-gray-500">{{ __('Cost') }}</p><p class="font-medium">{{ number_format((float) $product->cost, 2) }}</p></div>
            <div><p class="text-gray-500">{{ __('Sale price') }}</p><p class="font-medium">{{ number_format((float) $product->price, 2) }}</p></div>
        </div>
        <div class="card p-5 flex flex-col items-center justify-center">
            @if ($product->barcode ?: $product->sku)
                <div class="max-w-full overflow-hidden">{!! \App\Support\Barcode::svg($product->barcode ?: $product->sku, 50) !!}</div>
                <p class="mt-1 font-mono text-xs text-gray-600">{{ $product->barcode ?: $product->sku }}</p>
            @endif
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-3 border-b font-semibold">{{ __('Stock by warehouse') }}</div>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr>
                <th class="th">{{ __('Warehouse') }}</th><th class="th">{{ __('Bin') }}</th><th class="th">{{ __('Batch') }}</th><th class="th">{{ __('Expiry') }}</th><th class="th text-end">{{ __('Quantity') }}</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($levels as $l)
                    <tr>
                        <td class="td">{{ $l->warehouse->name }}</td><td class="td">{{ $l->location?->code ?? '—' }}</td>
                        <td class="td">{{ $l->batch?->batch_number ?? '—' }}</td>
                        <td class="td {{ $l->batch?->isExpired() ? 'text-red-600 font-medium' : '' }}">{{ $l->batch?->expires_at?->format('Y-m-d') ?? '—' }}</td>
                        <td class="td text-end font-medium">{{ $l->quantity }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="td text-center text-gray-500 py-6">{{ __('No stock on hand.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-3 border-b font-semibold">{{ __('Recent movements') }}</div>
        <table class="min-w-full divide-y divide-gray-200">
            <tbody class="divide-y divide-gray-100">
                @forelse ($movements as $m)
                    <tr>
                        <td class="td">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                        <td class="td"><x-status :value="$m->type" /></td>
                        <td class="td text-end">{{ $m->quantity }}</td>
                        <td class="td">{{ __(ucfirst($m->reason)) }}</td>
                        <td class="td">{{ $m->warehouse?->name }}</td>
                        <td class="td">{{ $m->reference }}</td>
                        <td class="td">{{ $m->user->name }}</td>
                    </tr>
                @empty
                    <tr><td class="td text-center text-gray-500 py-6">{{ __('No movements yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-page>
