<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<nav class="bg-white border-b border-gray-200">
    <div class="flex items-center justify-between h-14 px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-3">
            <button type="button" @click="sidebar = true" class="lg:hidden p-2 rounded-md text-gray-500 hover:bg-gray-100" aria-label="Menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
            </button>
            @can('stock.view')
                <form action="{{ route('scan.index') }}" method="get" class="hidden sm:block">
                    <input name="code" type="text" placeholder="{{ __('Scan or type a barcode / SKU...') }}" class="input w-64 !py-1.5">
                </form>
            @endcan
        </div>

        <div class="flex items-center gap-2">
            <livewire:notifications.bell />

            <div class="flex rounded-lg ring-1 ring-gray-300 overflow-hidden text-xs">
                <a href="{{ route('locale', 'en') }}" class="px-2.5 py-1.5 {{ app()->getLocale() === 'en' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-50' }}">EN</a>
                <a href="{{ route('locale', 'ar') }}" class="px-2.5 py-1.5 {{ app()->getLocale() === 'ar' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-50' }}">عربي</a>
            </div>

            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 focus:outline-none">
                        <span x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                        <span class="badge bg-indigo-100 text-indigo-700">{{ __(ucfirst(auth()->user()->role)) }}</span>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <x-dropdown-link :href="route('profile')" wire:navigate>{{ __('Profile') }}</x-dropdown-link>
                    <button wire:click="logout" class="w-full text-start">
                        <x-dropdown-link>{{ __('Log Out') }}</x-dropdown-link>
                    </button>
                </x-slot>
            </x-dropdown>
        </div>
    </div>
</nav>
