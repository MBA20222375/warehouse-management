@php
$roleMeta = [
    'admin' => ['crown' => 'key', 'desc' => __('Full access to everything'), 'pill' => 'bg-indigo-50 text-indigo-700', 'icon' => 'key'],
    'manager' => ['desc' => __('Manage catalog, orders, stocktakes and reports'), 'pill' => 'bg-blue-50 text-blue-700', 'icon' => 'users'],
    'storekeeper' => ['desc' => __('Stock movements, receiving and dispatch'), 'pill' => 'bg-amber-50 text-amber-700', 'icon' => 'cube'],
    'viewer' => ['desc' => __('Read-only access'), 'pill' => 'bg-slate-100 text-slate-600', 'icon' => 'eye'],
];
@endphp
<x-page :title="__('Users & permissions')" :crumbs="[__('Settings')]">
    <div class="grid grid-cols-1 xl:grid-cols-[1fr_340px] gap-5 items-start">
        {{-- Users table --}}
        <div class="card overflow-hidden">
            <div class="p-4 flex flex-wrap items-center gap-3 justify-between">
                <button wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />{{ __('Add user') }}</button>
                <div class="flex flex-wrap items-center gap-2">
                    <button wire:click="export" class="btn-secondary btn-sm"><x-icon name="arrow-down-tray" class="h-4 w-4" />{{ __('Export CSV') }}</button>
                    <div class="relative"><x-icon name="magnifying-glass" class="h-4 w-4 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400" />
                        <input wire:model.live.debounce.300ms="search" type="text" class="input !ps-9 !py-2 w-60" placeholder="{{ __('Search users...') }}"></div>
                </div>
            </div>
            @if ($filterByRole)
                <div class="px-4 pb-3"><span class="badge bg-indigo-50 text-indigo-700">{{ __('Role') }}: {{ __(ucfirst($role)) }}</span> <button wire:click="selectRole('{{ $role }}')" class="text-xs link ms-2">{{ __('Show all') }}</button></div>
            @endif
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead><tr><th class="th">#</th><th class="th">{{ __('User') }}</th><th class="th">{{ __('Role') }}</th><th class="th">{{ __('Email') }}</th><th class="th">{{ __('Status') }}</th><th class="th">{{ __('Last login') }}</th><th class="th text-end">{{ __('Actions') }}</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($users as $user)
                            <tr wire:key="user-{{ $user->id }}" class="hover:bg-slate-50/60">
                                <td class="td text-slate-400">{{ $users->firstItem() + $loop->index }}</td>
                                <td class="td"><div class="flex items-center gap-3">
                                    <span class="grid place-items-center h-9 w-9 rounded-full bg-indigo-100 text-indigo-700 text-sm font-semibold">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <span class="font-medium text-slate-800">{{ $user->name }} @if($user->id === auth()->id())<span class="text-xs text-slate-400">({{ __('you') }})</span>@endif</span></div></td>
                                <td class="td"><span class="badge {{ $roleMeta[$user->role]['pill'] ?? 'bg-slate-100 text-slate-600' }}">{{ __(ucfirst($user->role)) }}</span></td>
                                <td class="td" dir="ltr"><span class="block text-start">{{ $user->email }}</span></td>
                                <td class="td"><x-status :value="$user->is_active ? 'active' : 'inactive'" /></td>
                                <td class="td text-slate-500 whitespace-nowrap">{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="td"><x-row-actions>
                                    <button wire:click="edit({{ $user->id }})" class="icon-btn" title="{{ __('Edit') }}"><x-icon name="pencil-square" class="h-4 w-4" /></button>
                                    @if ($user->id !== auth()->id())
                                        <button wire:click="delete({{ $user->id }})" wire:confirm="{{ __('Are you sure?') }}" class="icon-btn icon-btn-danger" title="{{ __('Delete') }}"><x-icon name="trash" class="h-4 w-4" /></button>
                                        <x-slot name="more"><button wire:click="toggleActive({{ $user->id }})" class="w-full text-start px-4 py-2 text-sm hover:bg-slate-50">{{ $user->is_active ? __('Disable account') : __('Enable account') }}</button></x-slot>
                                    @endif
                                </x-row-actions></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        </div>

        {{-- Roles --}}
        <div class="card p-4">
            <div class="flex items-center justify-between mb-3"><h3 class="card-title">{{ __('Roles') }}</h3></div>
            <div class="space-y-2.5">
                @foreach ($roles as $r)
                    <button wire:click="selectRole('{{ $r }}')" class="w-full text-start flex items-center gap-3 p-3 rounded-xl border {{ $role === $r ? 'border-indigo-400 bg-indigo-50/50' : 'border-slate-200 hover:bg-slate-50' }}">
                        <span class="grid place-items-center h-10 w-10 rounded-full {{ $role === $r ? 'bg-amber-50 text-amber-500' : 'bg-slate-50 text-slate-500' }}"><x-icon :name="$roleMeta[$r]['icon']" class="h-5 w-5" /></span>
                        <span class="flex-1 leading-snug"><span class="block text-sm font-semibold text-slate-800">{{ __(ucfirst($r)) }}</span><span class="block text-xs text-slate-500">{{ __($roleMeta[$r]['desc']) }}</span></span>
                        <span class="grid place-items-center h-6 min-w-6 px-1.5 rounded-md bg-slate-100 text-xs text-slate-600">{{ $counts[$r] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="card p-5">
            <h3 class="card-title mb-4">{{ __('Role details') }}</h3>
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                    <span class="grid place-items-center h-11 w-11 rounded-full bg-amber-50 text-amber-500"><x-icon :name="$roleMeta[$role]['icon']" class="h-5 w-5" /></span>
                    <div><p class="font-semibold text-slate-800">{{ __(ucfirst($role)) }}</p><p class="text-xs text-slate-500">{{ __($roleMeta[$role]['desc']) }}</p></div>
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('Users') }}</dt><dd class="font-medium">{{ $counts[$role] ?? 0 }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('Permissions') }}</dt><dd class="font-medium">{{ collect($matrix[$role] ?? [])->filter()->count() }} / {{ count(\App\Support\Permissions::ALL) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('Status') }}</dt><dd><x-status value="active" /></dd></div>
                </dl>
            </div>
        </div>
        <div class="card p-5">
            <h3 class="card-title mb-4">{{ __('Quick actions') }}</h3>
            <div class="space-y-3">
                <button wire:click="create" class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700"><span>{{ __('Add new user') }}</span><x-icon name="user" class="h-5 w-5" /></button>
                <button wire:click="export" class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm font-medium hover:bg-emerald-100"><span>{{ __('Users report (CSV)') }}</span><x-icon name="document-text" class="h-5 w-5" /></button>
                <button wire:click="resetPermissions" wire:confirm="{{ __('Reset all role permissions to the defaults?') }}" class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-lg bg-blue-50 text-blue-700 text-sm font-medium hover:bg-blue-100"><span>{{ __('Reset permissions to defaults') }}</span><x-icon name="arrow-path" class="h-5 w-5" /></button>
                <a href="{{ route('activity.index') }}" wire:navigate class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-lg bg-slate-100 text-slate-700 text-sm font-medium hover:bg-slate-200"><span>{{ __('Activity log') }}</span><x-icon name="clock" class="h-5 w-5" /></a>
            </div>
        </div>
    </div>

    {{-- Permissions matrix --}}
    <div class="card overflow-hidden">
        <div class="p-5 flex items-center justify-between">
            <div><h3 class="card-title">{{ __('Permissions matrix') }}</h3><p class="text-xs text-slate-500 mt-0.5">{{ __('Tick what each role may do. Admins always have every permission.') }}</p></div>
            <button wire:click="savePermissions" class="btn-primary"><x-icon name="check" class="h-4 w-4" />{{ __('Save permissions') }}</button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead><tr><th class="th">{{ __('Permission') }}</th>@foreach ($roles as $r)<th class="th text-center">{{ __(ucfirst($r)) }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($groups as $label => $perms)
                        <tr class="bg-slate-50/60"><td colspan="{{ count($roles) + 1 }}" class="px-4 py-2 text-xs font-semibold text-indigo-700">{{ __($label) }}</td></tr>
                        @foreach ($perms as $p)
                            <tr wire:key="perm-{{ $p }}">
                                <td class="td">{{ __('perm.'.$p) }}</td>
                                @foreach ($roles as $r)
                                    <td class="td text-center">
                                        <input type="checkbox" class="h-4 w-4 rounded" @if ($r === 'admin') checked disabled @else wire:model="matrix.{{ $r }}.{{ str_replace('.', '_', $p) }}" @endif>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add / edit user modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4" wire:key="user-modal">
            <form wire:submit="save" class="card w-full max-w-lg p-6 space-y-4 shadow-xl" @click.outside="$wire.set('showForm', false)">
                <h3 class="card-title">{{ $editingId ? __('Edit user') : __('Add a user') }}</h3>
                <x-field :label="__('Name')" name="name"><input wire:model="name" type="text" class="input"></x-field>
                <x-field :label="__('Email')" name="email"><input wire:model="email" type="email" class="input" dir="ltr"></x-field>
                <x-field :label="$editingId ? __('New password (leave empty to keep)') : __('Password')" name="password"><input wire:model="password" type="password" class="input" dir="ltr"></x-field>
                <x-field :label="__('Role')" name="newRole"><select wire:model="newRole" class="input">@foreach ($roles as $r)<option value="{{ $r }}">{{ __(ucfirst($r)) }}</option>@endforeach</select></x-field>
                @if ($editingId)<label class="flex items-center gap-2 text-sm"><input wire:model="isActive" type="checkbox" class="rounded"> {{ __('Account is active') }}</label>@endif
                <div class="flex gap-2 pt-2"><button type="submit" class="btn-primary">{{ __('Save') }}</button><button type="button" wire:click="$set('showForm', false)" class="btn-secondary">{{ __('Cancel') }}</button></div>
            </form>
        </div>
    @endif
</x-page>
