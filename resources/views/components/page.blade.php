@props(['title', 'width' => 'max-w-7xl'])
<x-slot name="header">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $title }}</h2>
        @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
    </div>
</x-slot>
<div class="py-6">
    <div class="{{ $width }} mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-flash />
        {{ $slot }}
    </div>
</div>
