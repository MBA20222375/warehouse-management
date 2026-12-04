<x-page :title="$order ? __('Edit purchase order').' '.$order->number : __('New purchase order')" width="max-w-5xl">
    <div class="card p-6">
        <form wire:submit="save" class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-field :label="__('Supplier').' *'" name="supplier_id"><select wire:model="supplier_id" class="input"><option value="">{{ __('Choose...') }}</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></x-field>
                <x-field :label="__('Deliver to warehouse')" name="warehouse_id"><select wire:model="warehouse_id" class="input">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></x-field>
                <x-field :label="__('Expected date')" name="expected_at"><input wire:model="expected_at" type="date" class="input"></x-field>
                <x-field :label="__('Notes')" name="notes"><input wire:model="notes" type="text" class="input"></x-field>
            </div>

            <table class="min-w-full">
                <thead><tr><th class="th">{{ __('Product') }}</th><th class="th w-32">{{ __('Unit') }}</th><th class="th w-28">{{ __('Quantity') }}</th><th class="th w-32">{{ __('Unit cost') }}</th><th class="th w-10"></th></tr></thead>
                <tbody>
                    @foreach ($rows as $i => $row)
                        <tr wire:key="po-row-{{ $i }}">
                            <td class="pe-2 py-1"><select wire:model.live="rows.{{ $i }}.product_id" class="input"><option value="">{{ __('Product...') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }}</option>@endforeach</select>@error("rows.$i.product_id")<p class="text-sm text-red-600">{{ $message }}</p>@enderror</td>
                            <td class="pe-2 py-1"><select wire:model="rows.{{ $i }}.unit_id" class="input"><option value="">{{ __('Base') }}</option>@foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->symbol }}</option>@endforeach</select></td>
                            <td class="pe-2 py-1"><input wire:model="rows.{{ $i }}.quantity" type="number" min="1" class="input">@error("rows.$i.quantity")<p class="text-sm text-red-600">{{ $message }}</p>@enderror</td>
                            <td class="pe-2 py-1"><input wire:model="rows.{{ $i }}.unit_cost" type="number" step="0.01" min="0" class="input"></td>
                            <td class="py-1"><button type="button" wire:click="removeRow({{ $i }})" class="btn-secondary btn-sm">✕</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @error('rows')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

            <div class="flex gap-2">
                <button type="button" wire:click="addRow" class="btn-secondary">+ {{ __('Add line') }}</button>
                <button type="submit" class="btn-primary">{{ __('Save') }}</button>
                <a href="{{ route('purchase-orders.index') }}" wire:navigate class="btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-page>
