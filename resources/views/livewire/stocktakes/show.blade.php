<x-page :title="__('Stocktake').' '.$take->number" width="max-w-6xl">
    <x-slot name="actions">
        @if ($take->status === 'open' && auth()->user()->can('stocktakes.manage'))
            <button wire:click="saveCounts" class="btn-secondary">{{ __('Save counts') }}</button>
            <button wire:click="complete" wire:confirm="{{ __('Post all variances and close this count?') }}" class="btn-primary">{{ __('Complete and post variances') }}</button>
            <button wire:click="cancel" wire:confirm="{{ __('Are you sure?') }}" class="btn-secondary">{{ __('Cancel') }}</button>
        @endif
    </x-slot>

    <div class="card p-5 flex flex-wrap gap-8 text-sm">
        <div><p class="text-gray-500">{{ __('Warehouse') }}</p><p class="font-medium">{{ $warehouse->name }}</p></div>
        <div><p class="text-gray-500">{{ __('Status') }}</p><x-status :value="$take->status" /></div>
        <div><p class="text-gray-500">{{ __('Lines') }}</p><p class="font-medium">{{ $items->count() }}</p></div>
        <div><p class="text-gray-500">{{ __('Variances') }}</p><p class="font-medium">{{ $items->filter(fn ($i) => $i->variance())->count() }}</p></div>
    </div>

    @if ($take->status === 'open' && auth()->user()->can('stocktakes.manage'))
        <div class="card p-4">
            <form wire:submit="scanItem" class="flex items-center gap-3">
                <input wire:model="scan" type="text" class="input max-w-sm" placeholder="{{ __('Scan a barcode to add 1 to its count') }}" autocomplete="off">
                @error('scan')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
            </form>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr>
                <th class="th">{{ __('Product') }}</th><th class="th">{{ __('Bin') }}</th><th class="th">{{ __('Batch') }}</th>
                <th class="th text-end">{{ __('Expected') }}</th><th class="th w-32">{{ __('Counted') }}</th><th class="th text-end">{{ __('Variance') }}</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($items as $i)
                    @php($v = $take->status === 'open' ? (($counts[$i->id] ?? '') === '' ? null : (int) $counts[$i->id] - $i->expected_quantity) : $i->variance())
                    <tr wire:key="ti-{{ $i->id }}">
                        <td class="td font-medium">{{ $i->product->name }}<span class="block text-xs text-gray-400 font-mono">{{ $i->product->sku }}</span></td>
                        <td class="td">{{ $i->location?->code ?? '—' }}</td><td class="td">{{ $i->batch?->batch_number ?? '—' }}</td>
                        <td class="td text-end">{{ $i->expected_quantity }}</td>
                        <td class="td">
                            @if ($take->status === 'open' && auth()->user()->can('stocktakes.manage'))
                                <input wire:model.live.debounce.400ms="counts.{{ $i->id }}" type="number" min="0" class="input">
                            @else {{ $i->counted_quantity ?? '—' }} @endif
                        </td>
                        <td class="td text-end font-medium {{ $v ? ($v < 0 ? 'text-red-600' : 'text-green-600') : 'text-gray-400' }}">{{ $v === null ? '—' : ($v > 0 ? '+' : '').$v }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
</x-page>
