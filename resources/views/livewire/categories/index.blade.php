<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Categories</h2>
</x-slot>

<div class="py-8">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-2 rounded">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2 rounded">{{ session('error') }}</div>
        @endif

        <div class="bg-white shadow sm:rounded-lg p-6">
            <h3 class="font-semibold mb-4">{{ $editingId ? 'Edit category' : 'New category' }}</h3>
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-sm text-gray-600">Name</label>
                    <input wire:model="name" type="text" class="mt-1 w-full rounded border-gray-300" placeholder="e.g. Electronics">
                    @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Description</label>
                    <input wire:model="description" type="text" class="mt-1 w-full rounded border-gray-300">
                    @error('description') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">{{ $editingId ? 'Update' : 'Add' }}</button>
                    @if ($editingId)
                        <button type="button" wire:click="$set('editingId', null)" class="px-4 py-2 bg-gray-200 rounded">Cancel</button>
                    @endif
                </div>
            </form>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Products</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-6 py-3 font-medium">{{ $category->name }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ $category->description }}</td>
                            <td class="px-6 py-3">{{ $category->products_count }}</td>
                            <td class="px-6 py-3 text-right space-x-2">
                                <button wire:click="edit({{ $category->id }})" class="text-indigo-600 hover:underline">Edit</button>
                                <button wire:click="delete({{ $category->id }})" wire:confirm="Delete this category?" class="text-red-600 hover:underline">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-6 text-center text-gray-500">No categories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $categories->links() }}</div>
        </div>
    </div>
</div>
