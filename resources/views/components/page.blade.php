@props(['title', 'width' => 'max-w-[1500px]', 'crumbs' => []])
<div class="px-4 sm:px-8 py-6 {{ $width }} mx-auto space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-[26px] font-bold text-slate-900 leading-tight">{{ $title }}</h1>
            <nav class="mt-1.5 flex items-center gap-2 text-xs text-slate-500" aria-label="breadcrumb">
                <a href="{{ route('dashboard') }}" wire:navigate class="text-indigo-600 hover:underline">{{ __('Home') }}</a>
                @foreach ($crumbs as $c)
                    <span>/</span><span>{{ $c }}</span>
                @endforeach
                @if ($title !== __('Dashboard'))<span>/</span><span>{{ $title }}</span>@endif
            </nav>
        </div>
        @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
    </div>
    <x-flash />
    {{ $slot }}
</div>
