<x-page :title="__('Products')">
    <x-slot name="actions">
        @can('catalog.manage')
            <a href="{{ route('products.create') }}" wire:navigate class="btn-primary">+ {{ __('New product') }}</a>
        @endcan
    </x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-kpi :label="__('Total products')" :value="$stats['total']" :unit="__('products')" icon="cube" tone="indigo" />
        <x-kpi :label="__('Current stock value')" :value="\App\Models\Setting::money($stats['value'], false)" icon="banknotes" tone="purple" />
        <x-kpi :label="__('Low stock')" :value="$stats['low']" :unit="__('products')" icon="exclamation-triangle" tone="amber" />
        <x-kpi :label="__('Out of stock')" :value="$stats['out']" :unit="__('products')" icon="archive-box" tone="red" />
    </div>

    <div class="flex flex-wrap gap-3 items-center">
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search name, SKU or barcode...') }}" class="input w-72">
        <select wire:model.live="category" class="input w-48">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input wire:model.live="lowStockOnly" type="checkbox" class="rounded border-gray-300"> {{ __('Low stock only') }}
        </label>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="th">{{ __('SKU') }}</th><th class="th">{{ __('Name') }}</th><th class="th">{{ __('Category') }}</th>
                    <th class="th">{{ __('Supplier') }}</th><th class="th text-end">{{ __('Stock') }}</th><th class="th text-end">{{ __('Price') }}</th>
                    <th class="th">{{ __('Status') }}</th><th class="th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($products as $product)
                    <tr class="{{ $product->isLowStock() ? 'bg-red-50/60' : '' }}">
                        <td class="td font-mono">{{ $product->sku }}</td>
                        <td class="td font-medium"><a href="{{ route('products.show', $product) }}" wire:navigate class="link">{{ $product->name }}</a>
                            @if ($product->track_batches)<span class="badge bg-purple-100 text-purple-700 ms-1">{{ $product->has_expiry ? __('Expiry') : __('Batch') }}</span>@endif
                        </td>
                        <td class="td">{{ $product->category->name }}</td>
                        <td class="td">{{ $product->supplier?->name ?? '—' }}</td>
                        <td class="td text-end">{{ $product->stock }} {{ $product->unitLabel() }}
                            @if ($product->isLowStock())<span class="badge bg-red-100 text-red-700 ms-1">{{ __('low') }}</span>@endif
                        </td>
                        <td class="td text-end">{{ number_format((float) $product->price, 2) }}</td>
                        <td class="td"><span class="badge {{ $product->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">{{ $product->is_active ? __('active') : __('inactive') }}</span></td>
                        <td class="td text-end whitespace-nowrap">
                            @can('catalog.manage')
                                <a href="{{ route('products.edit', $product) }}" wire:navigate class="link">{{ __('Edit') }}</a>
                                <button wire:click="delete({{ $product->id }})" wire:confirm="{{ __('Delete this product?') }}" class="text-red-600 hover:underline ms-3">{{ __('Delete') }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="td text-center text-gray-500 py-8">{{ __('No products found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div class="p-4">{{ $products->links() }}</div>
    </div>
</x-page>
