@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Warehouse') }}</title>
        <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark')</script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div x-data="{ sidebar: window.innerWidth >= 1024, dark: document.documentElement.classList.contains('dark'), toggleDark() { this.dark = ! this.dark; document.documentElement.classList.toggle('dark', this.dark); localStorage.setItem('theme', this.dark ? 'dark' : 'light'); }, fullscreen() { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen(); } }" class="min-h-screen flex">
            {{-- Sidebar (right side in RTL) --}}
            <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 bg-black/50 z-30 lg:hidden no-print"></div>
            <aside x-show="sidebar" x-cloak class="fixed lg:sticky top-0 z-40 h-screen w-[260px] shrink-0 overflow-y-auto bg-gradient-to-b from-navy-900 to-navy-950 flex flex-col no-print">
                <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 px-5 py-6 text-white">
                    <span class="grid place-items-center h-11 w-11 rounded-xl bg-indigo-500/20 text-indigo-300"><x-icon name="cube-transparent" class="h-8 w-8" /></span>
                    <span class="leading-tight">
                        <span class="block font-bold text-lg">{{ __('Warehouse Manager') }}</span>
                        <span class="block text-xs text-slate-400">{{ __('Warehouse management system') }}</span>
                    </span>
                </a>
                <nav class="flex-1 px-3 pb-4 space-y-4">
                    @foreach (\App\Support\Menu::for(auth()->user()) as $section => $items)
                        <div class="space-y-1">
                            <p class="px-4 pt-1 pb-1 text-[11px] font-medium text-slate-500">{{ __($section) }}</p>
                            @foreach ($items as [$label, $route, $pattern, $perm, $icon])
                                <a href="{{ route($route) }}" wire:navigate class="side-link {{ request()->routeIs($pattern) ? 'side-link-active' : '' }}">
                                    <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
                                    <span class="flex-1">{{ __($label) }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
                <div class="border-t border-white/10 px-3 py-4">
                    <livewire:layout.logout-link />
                </div>
            </aside>

            <div class="flex-1 min-w-0 flex flex-col">
                <div class="no-print"><livewire:layout.navigation /></div>
                <main class="flex-1">{{ $slot }}</main>
                <footer class="no-print px-8 py-4 text-center text-xs text-slate-400">© {{ date('Y') }} {{ __('Warehouse Manager') }}</footer>
            </div>
        </div>
    </body>
</html>
