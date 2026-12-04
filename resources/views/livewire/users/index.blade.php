<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Users & Roles</h2>
</x-slot>

<div class="py-8">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-2 rounded">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2 rounded">{{ session('error') }}</div>
        @endif

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($users as $user)
                        <tr>
                            <td class="px-6 py-3 font-medium">{{ $user->name }} @if($user->id === auth()->id()) <span class="text-xs text-gray-500">(you)</span> @endif</td>
                            <td class="px-6 py-3 text-gray-600">{{ $user->email }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $user->role === 'admin' ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-700' }}">{{ $user->role }}</span>
                            </td>
                            <td class="px-6 py-3 text-right">
                                @if ($user->role === 'admin')
                                    <button wire:click="setRole({{ $user->id }}, 'staff')" class="text-orange-600 hover:underline">Make staff</button>
                                @else
                                    <button wire:click="setRole({{ $user->id }}, 'admin')" class="text-indigo-600 hover:underline">Make admin</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="p-4">{{ $users->links() }}</div>
        </div>
    </div>
</div>
