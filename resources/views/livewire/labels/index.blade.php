<x-page :title="__('Barcode labels')">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 no-print">
        <div class="card p-5 lg:col-span-1 space-y-3">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search name, SKU or barcode...') }}" class="input">
            <div class="max-h-72 overflow-y-auto divide-y">
                @foreach ($candidates as $p)
                    <label class="flex items-center gap-2 py-2 text-sm cursor-pointer">
                        <input type="checkbox" wire:click="toggle({{ $p->id }})" @checked(in_array($p->id, $selected)) class="rounded border-gray-300">
                        <span class="font-mono text-xs text-gray-500">{{ $p->sku }}</span> {{ $p->name }}
                    </label>
                @endforeach
            </div>
        </div>
        <div class="card p-5 lg:col-span-2 flex flex-wrap items-end gap-4 self-start">
            <x-field :label="__('Copies per product')"><input wire:model.live="copies" type="number" min="1" max="100" class="input w-28"></x-field>
            <label class="flex items-center gap-2 text-sm pb-2"><input wire:model.live="showPrice" type="checkbox" class="rounded border-gray-300"> {{ __('Show price') }}</label>
            <button type="button" onclick="window.print()" class="btn-primary" @disabled(! count($selected))>{{ __('Print labels') }}</button>
            <p class="text-sm text-gray-500">{{ trans_choice(':count product selected|:count products selected', count($selected)) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 print:gap-1">
        @foreach ($labels as $p)
            @for ($i = 0; $i < $copies; $i++)
                <div class="bg-white ring-1 ring-gray-300 rounded p-3 text-center break-inside-avoid">
                    <p class="text-sm font-semibold truncate">{{ $p->name }}</p>
                    <div class="flex justify-center overflow-hidden" dir="ltr">{!! \App\Support\Barcode::svg($p->barcode ?: $p->sku, 40, 1.4) !!}</div>
                    <p class="font-mono text-xs">{{ $p->barcode ?: $p->sku }}</p>
                    <p class="text-xs text-gray-500">{{ $p->sku }}@if ($showPrice) · {{ number_format((float) $p->price, 2) }} @endif</p>
                </div>
            @endfor
        @endforeach
    </div>
</x-page>
