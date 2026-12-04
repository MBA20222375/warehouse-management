<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $product ? 'Edit product' : 'New product' }}</h2>
</x-slot>

<div class="py-8">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow sm:rounded-lg p-6">
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-600">SKU *</label>
                    <input wire:model="sku" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="e.g. EL-001">
                    @error('sku') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Name *</label>
                    <input wire:model="name" type="text" class="mt-1 w-full rounded border-gray-300">
                    @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm text-gray-600">Description</label>
                    <textarea wire:model="description" rows="2" class="mt-1 w-full rounded border-gray-300"></textarea>
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Category *</label>
                    <select wire:model="category_id" class="mt-1 w-full rounded border-gray-300">
                        <option value="">Choose...</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Supplier</label>
                    <select wire:model="supplier_id" class="mt-1 w-full rounded border-gray-300">
                        <option value="">None</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Unit</label>
                    <input wire:model="unit" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="piece, box, kg...">
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Reorder level</label>
                    <input wire:model="reorder_level" type="number" min="0" class="mt-1 w-full rounded border-gray-300">
                    <p class="text-xs text-gray-500 mt-1">Alert shows when stock is at or below this.</p>
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Cost</label>
                    <input wire:model="cost" type="number" step="0.01" min="0" class="mt-1 w-full rounded border-gray-300">
                    @error('cost') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Sale price</label>
                    <input wire:model="price" type="number" step="0.01" min="0" class="mt-1 w-full rounded border-gray-300">
                    @error('price') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input wire:model="is_active" type="checkbox" class="rounded border-gray-300">
                    Active
                </label>
                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">{{ $product ? 'Update' : 'Create' }}</button>
                    <a href="{{ route('products.index') }}" wire:navigate class="px-4 py-2 bg-gray-200 rounded">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
