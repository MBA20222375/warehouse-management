<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
</x-slot>

<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white shadow sm:rounded-lg p-5">
                <p class="text-sm text-gray-500">Products</p>
                <p class="text-2xl font-bold">{{ $productsCount }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-5">
                <p class="text-sm text-gray-500">Categories / Suppliers</p>
                <p class="text-2xl font-bold">{{ $categoriesCount }} / {{ $suppliersCount }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-5">
                <p class="text-sm text-gray-500">Stock value (cost)</p>
                <p class="text-2xl font-bold">{{ number_format((float) $stockValue, 2) }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-5 {{ $lowStockCount > 0 ? 'ring-2 ring-red-300' : '' }}">
                <p class="text-sm text-gray-500">Low stock alerts</p>
                <p class="text-2xl font-bold {{ $lowStockCount > 0 ? 'text-red-600' : '' }}">{{ $lowStockCount }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white shadow sm:rounded-lg p-5">
                <p class="text-sm text-gray-500">Units in (last 30 days)</p>
                <p class="text-xl font-bold text-green-700">+{{ $movesIn }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-5">
                <p class="text-sm text-gray-500">Units out (last 30 days)</p>
                <p class="text-xl font-bold text-orange-700">-{{ $movesOut }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b font-semibold flex justify-between items-center">
                    <span>Low stock</span>
                    <a href="{{ route('products.index') }}" wire:navigate class="text-sm text-indigo-600 hover:underline">All products</a>
                </div>
                <table class="min-w-full divide-y divide-gray-200">
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($lowStock as $product)
                            <tr>
                                <td class="px-6 py-3 font-medium">{{ $product->name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $product->category->name }}</td>
                                <td class="px-6 py-3 text-right">
                                    <span class="px-2 py-0.5 text-xs bg-red-100 text-red-700 rounded-full">
                                        {{ $product->stock }} / min {{ $product->reorder_level }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="px-6 py-6 text-center text-gray-500">All stock levels are healthy.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b font-semibold flex justify-between items-center">
                    <span>Recent movements</span>
                    <a href="{{ route('movements.index') }}" wire:navigate class="text-sm text-indigo-600 hover:underline">All movements</a>
                </div>
                <table class="min-w-full divide-y divide-gray-200">
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($recentMovements as $movement)
                            <tr>
                                <td class="px-6 py-3 text-gray-600 text-sm">{{ $movement->created_at->format('m-d H:i') }}</td>
                                <td class="px-6 py-3 font-medium">{{ $movement->product->name }}</td>
                                <td class="px-6 py-3">
                                    <span class="px-2 py-0.5 text-xs rounded-full {{ $movement->type === 'in' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700' }}">
                                        {{ strtoupper($movement->type) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right">{{ $movement->quantity }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-6 py-6 text-center text-gray-500">No movements yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
