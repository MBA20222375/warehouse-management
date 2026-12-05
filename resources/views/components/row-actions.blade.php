{{-- Row action buttons: slot holds icon buttons; "more" slot holds dropdown menu items. --}}
<div class="flex items-center gap-1.5 justify-end whitespace-nowrap">
    {{ $slot }}
    @isset($more)
        <div x-data="{ open: false }" class="relative">
            <button type="button" @click="open = ! open" class="icon-btn"><x-icon name="ellipsis-vertical" class="h-4 w-4" /></button>
            <div x-show="open" x-cloak @click.outside="open = false" @click="open = false" class="absolute end-0 mt-1 w-40 card shadow-lg py-1 z-30 text-start">{{ $more }}</div>
        </div>
    @endisset
</div>
