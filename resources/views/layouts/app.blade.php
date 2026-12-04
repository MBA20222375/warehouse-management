@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Warehouse') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|tajawal:400,500,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100">
        <div x-data="{ sidebar: false }" class="min-h-screen lg:flex">
            {{-- Sidebar --}}
            <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 bg-black/40 z-30 lg:hidden no-print"></div>
            <aside :class="sidebar ? 'translate-x-0' : '{{ $rtl ? 'translate-x-full' : '-translate-x-full' }} lg:translate-x-0'"
                   class="fixed lg:sticky top-0 z-40 h-screen w-64 shrink-0 overflow-y-auto bg-slate-900 p-4 transition-transform no-print">
                <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2 px-2 py-3 text-white">
                    <span class="grid place-items-center h-9 w-9 rounded-lg bg-indigo-500 font-bold">W</span>
                    <span class="font-semibold">{{ __('Warehouse Manager') }}</span>
                </a>
                <nav class="mt-4 space-y-5">
                    @foreach (\App\Support\Menu::for(auth()->user()) as $section => $items)
                        <div>
                            <p class="px-3 mb-1 text-[11px] uppercase tracking-wider text-slate-500">{{ __($section) }}</p>
                            @foreach ($items as [$label, $route, $pattern])
                                <a href="{{ route($route) }}" wire:navigate class="side-link {{ request()->routeIs($pattern) ? 'side-link-active' : '' }}">{{ __($label) }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
            </aside>

            <div class="flex-1 min-w-0">
                <div class="no-print"><livewire:layout.navigation /></div>

                @if (isset($header))
                    <header class="bg-white border-b border-gray-200">
                        <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">{{ $header }}</div>
                    </header>
                @endif

                <main>{{ $slot }}</main>
            </div>
        </div>
    </body>
</html>
