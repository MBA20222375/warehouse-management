<x-page :title="$return->number" :crumbs="[__('Returns')]">
    <x-slot name="actions">
        @if ($return->isPending() && auth()->user()->can('returns.manage'))
            <button wire:click="process" wire:confirm="{{ __('Process this return and update stock?') }}" class="btn-primary"><x-icon name="check" class="h-4 w-4" />{{ __('Process return') }}</button>
            <button wire:click="cancel" wire:confirm="{{ __('Cancel this return?') }}" class="btn-secondary">{{ __('Cancel return') }}</button>
        @endif
        <a href="{{ route('returns.index') }}" wire:navigate class="btn-secondary">{{ __('Back') }}</a>
    </x-slot>

    @error('return')<div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2 rounded-lg text-sm">{{ $message }}</div>@enderror

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="card p-6 lg:col-span-2">
            <h3 class="card-title mb-4">{{ __('Return details') }}</h3>
            <dl class="grid grid-cols-2 md:grid-cols-3 gap-y-5 gap-x-4 text-sm">
                <div><dt class="label">{{ __('Type') }}</dt><dd class="font-medium">{{ $return->isSales() ? __('Sales return') : __('Purchase return') }}</dd></div>
                <div><dt class="label">{{ $return->isSales() ? __('Customer') : __('Supplier') }}</dt><dd class="font-medium">{{ $return->partyName() }}</dd></div>
                <div><dt class="label">{{ __('Original document') }}</dt><dd class="font-medium">{{ $return->originalNumber() ?? '—' }}</dd></div>
                <div><dt class="label">{{ __('Warehouse') }}</dt><dd class="font-medium">{{ $return->warehouse->name }}</dd></div>
                <div><dt class="label">{{ __('Date') }}</dt><dd class="font-medium">{{ $return->returned_at->format('Y-m-d') }}</dd></div>
                <div><dt class="label">{{ __('Status') }}</dt><dd><x-status :value="$return->status" /></dd></div>
                <div><dt class="label">{{ __('Settlement') }}</dt><dd class="font-medium">{{ $return->settlement === 'credit' ? __('Credit note') : __('Refund') }}</dd></div>
                <div><dt class="label">{{ __('Reason') }}</dt><dd class="font-medium">{{ $return->reason ?: '—' }}</dd></div>
                <div><dt class="label">{{ __('Created by') }}</dt><dd class="font-medium">{{ $return->user->name }}</dd></div>
            </dl>
            @if ($return->notes)<p class="mt-5 text-sm text-slate-500">{{ $return->notes }}</p>@endif
        </div>
        <div class="card p-6 flex flex-col justify-center">
            <p class="text-sm text-slate-500">{{ __('Return total') }}</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ \App\Models\Setting::money($return->total) }}</p>
            <p class="text-xs text-slate-500 mt-3">
                @if ($return->status === 'completed')
                    {{ $return->settlement === 'credit' ? __('Added to the balance as a credit note.') : __('Refunded to the :party.', ['party' => $return->isSales() ? __('customer') : __('supplier')]) }}
                @elseif ($return->isPending())
                    {{ __('Stock is not changed until the return is processed.') }}
                @endif
            </p>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200"><h3 class="card-title">{{ __('Items') }}</h3></div>
        <table class="min-w-full">
            <thead><tr><th class="th">{{ __('Product') }}</th><th class="th">{{ __('Batch') }}</th><th class="th">{{ __('Quantity') }}</th><th class="th">{{ __('Unit price') }}</th><th class="th">{{ __('Total') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($return->items as $item)
                    <tr><td class="td font-medium text-slate-800">{{ $item->product->name }}</td><td class="td">{{ $item->batch?->batch_number ?? '—' }}</td><td class="td">{{ $item->quantity }}</td><td class="td">{{ \App\Models\Setting::money($item->unit_price) }}</td><td class="td">{{ \App\Models\Setting::money($item->lineTotal()) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-page>
