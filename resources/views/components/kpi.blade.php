@props(['label', 'value', 'unit' => null, 'icon' => 'cube', 'tone' => 'indigo', 'trend' => null, 'sub' => null, 'href' => null])
@php
$tones = [
    'indigo' => 'bg-indigo-50 text-indigo-600', 'green' => 'bg-emerald-50 text-emerald-600', 'amber' => 'bg-amber-50 text-amber-500',
    'red' => 'bg-red-50 text-red-500', 'blue' => 'bg-blue-50 text-blue-600', 'purple' => 'bg-purple-50 text-purple-600', 'orange' => 'bg-orange-50 text-orange-500',
];
$tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif {{ $attributes->class(['card p-5 flex items-center gap-4', 'hover:border-indigo-300 transition' => $href]) }}>
    <span class="kpi-tile {{ $tones[$tone] ?? $tones['indigo'] }}"><x-icon :name="$icon" class="h-7 w-7" /></span>
    <div class="min-w-0 flex-1">
        <p class="text-[13px] text-slate-500">{{ $label }}</p>
        <p class="text-2xl font-bold text-slate-900 leading-snug">{{ $value }}@if ($unit)<span class="text-xs font-normal text-slate-400 ms-1">{{ $unit }}</span>@endif</p>
        @if ($sub)<p class="text-xs text-slate-400">{{ $sub }}</p>@endif
        @if ($trend !== null)
            <p class="text-xs mt-0.5 {{ $trend >= 0 ? 'text-emerald-600' : 'text-red-500' }}">{{ $trend >= 0 ? '↑' : '↓' }} {{ abs($trend) }}% <span class="text-slate-400">{{ __('vs last month') }}</span></p>
        @endif
    </div>
</{{ $tag }}>
