@props(['name'])
@php
    static $cache = [];
    $svg = $cache[$name] ??= (@file_get_contents(resource_path("svg/{$name}.svg")) ?: '');
    $svg = preg_replace('/<svg /', '<svg '.$attributes->merge(['class' => 'h-5 w-5'])->toHtml().' ', $svg, 1);
@endphp
{!! $svg !!}
