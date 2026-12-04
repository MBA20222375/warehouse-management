<x-page :title="__('Stock movements')">
    @if ($canMove)
        <div class="card p-5">
            <h3 class="font-semibold mb-4">{{ __('Record a movement') }}</h3>
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                @include('livewire._stockform')
                <x-field :label="__('Type')" name="type">
                    <select wire:model.live="type" class="input"><option value="in">{{ __('Stock in') }}</option><option value="out">{{ __('Stock out') }}</option></select>
                </x-field>
                @if ($product && $type === 'in' && $product->track_batches)
                    <x-field :label="__('Batch number')" name="batch_number"><input wire:model="batch_number" type="text" class="input"></x-field>
                    @if ($product->has_expiry)
                        <x-field :label="__('Expiry date')" name="expires_at"><input wire:model="expires_at" type="date" class="input"></x-field>
                    @endif
                @endif
                @if ($product && $type === 'out' && $stockBatches->isNotEmpty())
                    <x-field :label="__('Batch')" name="batch_id" :hint="__('Leave on automatic to use the earliest expiry first.')">
                        <select wire:model="batch_id" class="input">
                            <option value="">{{ __('Automatic (earliest expiry first)') }}</option>
                            @foreach ($stockBatches as $r)<option value="{{ $r['batch']->id }}">{{ $r['batch']->batch_number }} @if($r['batch']->expires_at) - {{ $r['batch']->expires_at->format('Y-m-d') }} @endif ({{ $r['quantity'] }})</option>@endforeach
                        </select>
                    </x-field>
                @endif
                <x-field :label="__('Reference')" name="reference"><input wire:model="reference" type="text" class="input" placeholder="PO-1001"></x-field>
                <x-field :label="__('Notes')" name="notes"><input wire:model="notes" type="text" class="input"></x-field>
                <div class="self-end"><button type="submit" class="btn-primary">{{ __('Record movement') }}</button></div>
            </form>
        </div>
    @endif

    <div class="flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="f_search" type="text" placeholder="{{ __('Search product or reference...') }}" class="input w-64">
        <select wire:model.live="f_warehouse" class="input w-48"><option value="">{{ __('All warehouses') }}</option>@foreach ($allWarehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
        <select wire:model.live="f_type" class="input w-36"><option value="">{{ __('In & out') }}</option><option value="in">{{ __('In') }}</option><option value="out">{{ __('Out') }}</option></select>
        <select wire:model.live="f_reason" class="input w-44"><option value="">{{ __('All reasons') }}</option>@foreach ($reasons as $r)<option value="{{ $r }}">{{ __(ucfirst($r)) }}</option>@endforeach</select>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr>
                <th class="th">{{ __('Date') }}</th><th class="th">{{ __('Product') }}</th><th class="th">{{ __('Warehouse') }}</th><th class="th">{{ __('Type') }}</th>
                <th class="th text-end">{{ __('Qty') }}</th><th class="th text-end">{{ __('Stock after') }}</th><th class="th">{{ __('Reason') }}</th><th class="th">{{ __('Batch') }}</th><th class="th">{{ __('Reference') }}</th><th class="th">{{ __('User') }}</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($movements as $m)
                    <tr>
                        <td class="td whitespace-nowrap">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                        <td class="td font-medium">{{ $m->product->name }}</td>
                        <td class="td">{{ $m->warehouse?->name }}@if ($m->location) <span class="text-gray-400">/ {{ $m->location->code }}</span>@endif</td>
                        <td class="td"><x-status :value="$m->type" /></td>
                        <td class="td text-end">{{ $m->quantity }}</td>
                        <td class="td text-end">{{ $m->stock_after }}</td>
                        <td class="td">{{ __(ucfirst($m->reason)) }}</td>
                        <td class="td">{{ $m->batch?->batch_number }}</td>
                        <td class="td">{{ $m->reference }}</td>
                        <td class="td">{{ $m->user->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="td text-center text-gray-500 py-8">{{ __('No movements yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div class="p-4">{{ $movements->links() }}</div>
    </div>
</x-page>
