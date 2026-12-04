<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Suppliers</h2>
</x-slot>

<div class="py-8">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-2 rounded">{{ session('status') }}</div>
        @endif

        <div class="bg-white shadow sm:rounded-lg p-6">
            <h3 class="font-semibold mb-4">{{ $editingId ? 'Edit supplier' : 'New supplier' }}</h3>
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm text-gray-600">Name *</label>
                    <input wire:model="name" type="text" class="mt-1 w-full rounded border-gray-300">
                    @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Contact person</label>
                    <input wire:model="contact_name" type="text" class="mt-1 w-full rounded border-gray-300">
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Phone</label>
                    <input wire:model="phone" type="text" class="mt-1 w-full rounded border-gray-300">
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Email</label>
                    <input wire:model="email" type="email" class="mt-1 w-full rounded border-gray-300">
                    @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm text-gray-600">Address</label>
                    <input wire:model="address" type="text" class="mt-1 w-full rounded border-gray-300">
                </div>
                <div class="sm:col-span-3 flex gap-2">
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Products</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="px-6 py-3 font-medium">{{ $supplier->name }}</td>
                            <td class="px-6 py-3 text-gray-600">{{ $supplier->contact_name }}</td>
                            <td class="px-6 py-3">{{ $supplier->phone }}</td>
                            <td class="px-6 py-3">{{ $supplier->email }}</td>
                            <td class="px-6 py-3">{{ $supplier->products_count }}</td>
                            <td class="px-6 py-3 text-right space-x-2">
                                <button wire:click="edit({{ $supplier->id }})" class="text-indigo-600 hover:underline">Edit</button>
                                <button wire:click="delete({{ $supplier->id }})" wire:confirm="Delete this supplier?" class="text-red-600 hover:underline">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-6 text-center text-gray-500">No suppliers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $suppliers->links() }}</div>
        </div>
    </div>
</div>
