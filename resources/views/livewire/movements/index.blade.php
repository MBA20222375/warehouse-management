<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Stock Movements</h2>
</x-slot>

<div class="py-8">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-2 rounded">{{ session('status') }}</div>
        @endif

        <div class="bg-white shadow sm:rounded-lg p-6">
            <h3 class="font-semibold mb-4">Record a movement</h3>
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-6 gap-4 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-sm text-gray-600">Product</label>
                    <select wire:model="product_id" class="mt-1 w-full rounded border-gray-300">
                        <option value="">Choose...</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }}) — stock: {{ $product->stock }}</option>
                        @endforeach
                    </select>
                    @error('product_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Type</label>
                    <select wire:model="type" class="mt-1 w-full rounded border-gray-300">
                        <option value="in">Stock in</option>
                        <option value="out">Stock out</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Quantity</label>
                    <input wire:model="quantity" type="number" min="1" class="mt-1 w-full rounded border-gray-300">
                    @error('quantity') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Reference</label>
                    <input wire:model="reference" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="PO-123 / invoice">
                </div>
                <div class="flex gap-2">
                    <input wire:model="notes" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="Notes">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 whitespace-nowrap">Save</button>
                </div>
            </form>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Qty</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Stock after</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="px-6 py-3 text-gray-600">{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-6 py-3 font-medium">{{ $movement->product->name }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $movement->type === 'in' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700' }}">
                                    {{ $movement->type === 'in' ? 'IN' : 'OUT' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right">{{ $movement->quantity }}</td>
                            <td class="px-6 py-3 text-right">{{ $movement->stock_after }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ $movement->user->name }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ $movement->reference }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-6 text-center text-gray-500">No movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $movements->links() }}</div>
        </div>
    </div>
</div>
