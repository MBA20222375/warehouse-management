<x-page :title="__('New return')" :crumbs="[__('Returns')]">
    <form wire:submit="save" class="space-y-5">
        <div class="card p-6">
            <h3 class="card-title mb-4">{{ __('Return details') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-field :label="__('Return type')" name="type">
                    <select wire:model.live="type" class="input"><option value="sales">{{ __('Sales return (from a customer)') }}</option><option value="purchase">{{ __('Purchase return (to a supplier)') }}</option></select>
                </x-field>
                <x-field :label="$type === 'sales' ? __('Sales order') : __('Purchase order')" name="orderId" class="md:col-span-2">
                    <select wire:model.live="orderId" class="input"><option value="">{{ __('Choose...') }}</option>@foreach ($orders as $o)<option value="{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</select>
                </x-field>
                <x-field :label="__('Settlement')" name="settlement" :hint="$settlement === 'credit' ? __('The amount is added to the balance as a credit note.') : __('Money is paid back.')">
                    <select wire:model.live="settlement" class="input"><option value="refund">{{ __('Refund') }}</option><option value="credit">{{ __('Credit note') }}</option></select>
                </x-field>
                <x-field :label="__('Return date')" name="returnedAt"><input wire:model="returnedAt" type="date" class="input"></x-field>
                <x-field :label="__('Reason')" name="reason"><input wire:model="reason" type="text" class="input" placeholder="{{ __('Damaged, wrong item, ...') }}"></x-field>
                <x-field :label="__('Notes')" name="notes" class="md:col-span-3"><input wire:model="notes" type="text" class="input"></x-field>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200"><h3 class="card-title">{{ __('Items to return') }}</h3></div>
            @error('items')<p class="px-6 pt-3 text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead><tr><th class="th">{{ __('Product') }}</th><th class="th">{{ __('Returnable') }}</th><th class="th">{{ __('Unit price') }}</th><th class="th">{{ __('Batch') }}</th><th class="th">{{ __('Quantity to return') }}</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($lines as $i => $l)
                            <tr wire:key="line-{{ $l['item_id'] }}">
                                <td class="td font-medium text-slate-800">{{ $l['name'] }}</td>
                                <td class="td">{{ $l['max'] }}</td>
                                <td class="td">{{ \App\Models\Setting::money($l['price']) }}</td>
                                <td class="td">
                                    @if ($l['needs_batch'])
                                        <select wire:model="lines.{{ $i }}.batch_id" class="input !w-44 !py-1.5"><option value="">{{ __('Choose...') }}</option>@foreach ($batches[$l['product_id']] ?? [] as $b)<option value="{{ $b->id }}">{{ $b->batch_number }}</option>@endforeach</select>
                                        @error("lines.$i.batch_id")<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                                    @else <span class="text-slate-400">—</span> @endif
                                </td>
                                <td class="td"><input wire:model="lines.{{ $i }}.quantity" type="number" min="0" max="{{ $l['max'] }}" class="input !w-28 !py-1.5"></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="td text-center text-slate-500 py-8">{{ $orderId ? __('Everything on this order has already been returned.') : __('Choose an order to list its items.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />{{ __('Save return') }}</button>
            <a href="{{ route('returns.index') }}" wire:navigate class="btn-secondary">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-page>
