@props(['label', 'name' => null, 'hint' => null])
<div {{ $attributes->only('class') }}>
    <label class="label">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)<p class="text-xs text-gray-500 mt-1">{{ $hint }}</p>@endif
    @if ($name) @error($name) <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror @endif
</div>
