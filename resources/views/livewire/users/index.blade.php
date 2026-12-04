<x-page :title="__('Users & roles')" width="max-w-6xl">
    <div class="card p-5">
        <h3 class="font-semibold mb-4">{{ __('Add a user') }}</h3>
        <form wire:submit="addUser" class="grid grid-cols-1 sm:grid-cols-5 gap-4 items-start">
            <x-field :label="__('Name')" name="name"><input wire:model="name" type="text" class="input"></x-field>
            <x-field :label="__('Email')" name="email"><input wire:model="email" type="email" class="input"></x-field>
            <x-field :label="__('Password')" name="password"><input wire:model="password" type="password" class="input"></x-field>
            <x-field :label="__('Role')" name="newRole"><select wire:model="newRole" class="input">@foreach ($roles as $r)<option value="{{ $r }}">{{ __(ucfirst($r)) }}</option>@endforeach</select></x-field>
            <div class="self-end"><button type="submit" class="btn-primary">{{ __('Add') }}</button></div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('Name') }}</th><th class="th">{{ __('Email') }}</th><th class="th">{{ __('Role') }}</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="td font-medium">{{ $user->name }} @if($user->id === auth()->id()) <span class="text-xs text-gray-500">({{ __('you') }})</span> @endif</td>
                        <td class="td">{{ $user->email }}</td>
                        <td class="td">
                            <select wire:change="setRole({{ $user->id }}, $event.target.value)" class="input !w-40 !py-1">
                                @foreach ($roles as $r)<option value="{{ $r }}" @selected($user->role === $r)>{{ __(ucfirst($r)) }}</option>@endforeach
                            </select>
                        </td>
                        <td class="td text-end">@if ($user->id !== auth()->id())<button wire:click="delete({{ $user->id }})" wire:confirm="{{ __('Are you sure?') }}" class="text-red-600 hover:underline">{{ __('Delete') }}</button>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $users->links() }}</div>
    </div>

    <div class="card p-5">
        <h3 class="font-semibold mb-3">{{ __('What each role can do') }}</h3>
        <ul class="text-sm text-gray-600 space-y-1 list-disc ps-5">
            <li><b>{{ __('Admin') }}</b>: {{ __('everything, including users and roles.') }}</li>
            <li><b>{{ __('Manager') }}</b>: {{ __('manage catalog, partners, warehouses, orders, stocktakes and reports; no user management.') }}</li>
            <li><b>{{ __('Storekeeper') }}</b>: {{ __('record stock movements, adjustments, transfers, receiving, dispatch and counts; read-only catalog.') }}</li>
            <li><b>{{ __('Viewer') }}</b>: {{ __('read-only access to stock, orders and reports.') }}</li>
        </ul>
    </div>
</x-page>
