<x-slot name="header">
    <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Products</h2>
        <a href="{{ route('products.create') }}" wire:navigate class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">+ New product</a>
    </div>
</x-slot>

<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-2 rounded">{{ session('status') }}</div>
        @endif

        <div class="flex flex-wrap gap-3 items-center">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search name or SKU..." class="rounded border-gray-300 w-72">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input wire:model.live="lowStockOnly" type="checkbox" class="rounded border-gray-300">
                Low stock only
            </label>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Supplier</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Stock</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($products as $product)
                        <tr class="{{ $product->isLowStock() ? 'bg-red-50' : '' }}">
                            <td class="px-6 py-3 font-mono text-sm">{{ $product->sku }}</td>
                            <td class="px-6 py-3 font-medium">{{ $product->name }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ $product->category->name }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ $product->supplier?->name ?? '—' }}</td>
                            <td class="px-6 py-3 text-right">
                                {{ $product->stock }} {{ $product->unit }}(s)
                                @if ($product->isLowStock())
                                    <span class="ml-1 px-2 py-0.5 text-xs bg-red-100 text-red-700 rounded-full">low</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right">{{ number_format((float) $product->price, 2) }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $product->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $product->is_active ? 'active' : 'inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right space-x-2">
                                <a href="{{ route('products.edit', $product) }}" wire:navigate class="text-indigo-600 hover:underline">Edit</a>
                                <button wire:click="delete({{ $product->id }})" wire:confirm="Delete this product and its movement history?" class="text-red-600 hover:underline">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-6 text-center text-gray-500">No products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $products->links() }}</div>
        </div>
    </div>
</div>
