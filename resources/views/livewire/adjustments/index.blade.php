<x-page :title="__('Stock adjustments')">
    <div class="card p-5">
        <p class="text-sm text-gray-500 mb-4">{{ __('Use adjustments to correct stock for damage, loss, expiry or found items. Every adjustment is logged.') }}</p>
        <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
            @include('livewire._stockform')
            <x-field :label="__('Direction')" name="direction">
                <select wire:model.live="direction" class="input"><option value="out">{{ __('Decrease stock') }}</option><option value="in">{{ __('Increase stock') }}</option></select>
            </x-field>
            <x-field :label="__('Cause')" name="cause">
                <select wire:model="cause" class="input">@foreach ($causes as $c)<option value="{{ $c }}">{{ __(ucfirst($c)) }}</option>@endforeach</select>
            </x-field>
            @if ($product && $direction === 'in' && $product->track_batches)
                <x-field :label="__('Batch number')" name="batch_number"><input wire:model="batch_number" type="text" class="input"></x-field>
                @if ($product->has_expiry)<x-field :label="__('Expiry date')" name="expires_at"><input wire:model="expires_at" type="date" class="input"></x-field>@endif
            @endif
            @if ($product && $direction === 'out' && $stockBatches->isNotEmpty())
                <x-field :label="__('Batch')" name="batch_id">
                    <select wire:model="batch_id" class="input">
                        <option value="">{{ __('Automatic (earliest expiry first)') }}</option>
                        @foreach ($stockBatches as $r)<option value="{{ $r['batch']->id }}">{{ $r['batch']->batch_number }} ({{ $r['quantity'] }})</option>@endforeach
                    </select>
                </x-field>
            @endif
            <x-field :label="__('Notes')" name="notes"><input wire:model="notes" type="text" class="input"></x-field>
            <div class="self-end"><button type="submit" class="btn-primary">{{ __('Post adjustment') }}</button></div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-3 border-b font-semibold">{{ __('Recent adjustments') }}</div>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('Date') }}</th><th class="th">{{ __('Product') }}</th><th class="th">{{ __('Warehouse') }}</th><th class="th">{{ __('Type') }}</th><th class="th text-end">{{ __('Qty') }}</th><th class="th">{{ __('Reference') }}</th><th class="th">{{ __('Notes') }}</th><th class="th">{{ __('User') }}</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($adjustments as $m)
                    <tr><td class="td">{{ $m->created_at->format('Y-m-d H:i') }}</td><td class="td font-medium">{{ $m->product->name }}</td><td class="td">{{ $m->warehouse?->name }}</td><td class="td"><x-status :value="$m->type" /></td><td class="td text-end">{{ $m->quantity }}</td><td class="td">{{ $m->reference }}</td><td class="td">{{ $m->notes }}</td><td class="td">{{ $m->user->name }}</td></tr>
                @empty
                    <tr><td colspan="8" class="td text-center text-gray-500 py-6">{{ __('No adjustments yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $adjustments->links() }}</div>
    </div>
</x-page>
