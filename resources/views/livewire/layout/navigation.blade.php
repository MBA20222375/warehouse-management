<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php($other = app()->getLocale() === 'ar' ? 'en' : 'ar')
<header class="bg-white border-b border-slate-200 sticky top-0 z-20">
    <div class="flex items-center gap-3 h-[68px] px-4 sm:px-8">
        <button type="button" @click="sidebar = ! sidebar" class="icon-btn !border-0" aria-label="Menu"><x-icon name="bars-3" class="h-6 w-6" /></button>

        @can('stock.view')
            <form action="{{ route('scan.index') }}" method="get" class="hidden md:block relative">
                <x-icon name="magnifying-glass" class="h-4 w-4 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400" />
                <input name="code" type="text" placeholder="{{ __('Scan or type a barcode / SKU...') }}" class="input w-72 !ps-9 !py-2 bg-slate-50">
            </form>
        @endcan

        <div class="ms-auto flex items-center gap-1.5">
            <button type="button" @click="fullscreen()" class="icon-btn !border-0 hidden sm:grid" title="{{ __('Fullscreen') }}"><x-icon name="arrows-pointing-out" class="h-5 w-5" /></button>
            <button type="button" @click="toggleDark()" class="icon-btn !border-0" title="{{ __('Dark mode') }}">
                <span x-show="! dark"><x-icon name="moon" class="h-5 w-5" /></span>
                <span x-show="dark" x-cloak><x-icon name="sun" class="h-5 w-5" /></span>
            </button>
            <a href="{{ route('locale', $other) }}" class="icon-btn !border-0 text-xs font-semibold" title="{{ __('Language') }}">{{ $other === 'en' ? 'EN' : 'ع' }}</a>
            <livewire:notifications.bell />

            <div x-data="{ open: false }" class="relative ms-2 ps-3 border-s border-slate-200">
                <button @click="open = ! open" class="flex items-center gap-3">
                    <span class="grid place-items-center h-10 w-10 rounded-full bg-indigo-100 text-indigo-700 font-semibold text-sm">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="hidden sm:block text-start leading-tight">
                        <span class="block text-sm font-semibold text-slate-800" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                        <span class="block text-xs text-slate-500">{{ __(ucfirst(auth()->user()->role)) }}</span>
                    </span>
                    <x-icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" class="absolute end-0 mt-3 w-48 card shadow-lg py-1 z-50">
                    <a href="{{ route('profile') }}" wire:navigate class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-slate-50"><x-icon name="user" class="h-4 w-4" />{{ __('Profile') }}</a>
                    <button wire:click="logout" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-slate-50"><x-icon name="arrow-right-on-rectangle" class="h-4 w-4" />{{ __('Log Out') }}</button>
                </div>
            </div>
        </div>
    </div>
</header>
