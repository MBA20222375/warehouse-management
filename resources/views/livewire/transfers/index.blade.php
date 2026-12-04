<x-page :title="__('Stock transfers')">
    @if ($canTransfer)
        <div class="card p-5">
            <h3 class="font-semibold mb-4">{{ __('New transfer') }}</h3>
            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-field :label="__('From warehouse')" name="from_warehouse_id"><select wire:model.live="from_warehouse_id" class="input">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></x-field>
                    <x-field :label="__('To warehouse')" name="to_warehouse_id"><select wire:model="to_warehouse_id" class="input"><option value="">{{ __('Choose...') }}</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></x-field>
                    <x-field :label="__('Notes')" name="notes"><input wire:model="notes" type="text" class="input"></x-field>
                </div>
                <div class="space-y-2">
                    @foreach ($rows as $i => $row)
                        <div class="flex flex-wrap items-start gap-2" wire:key="row-{{ $i }}">
                            <div class="flex-1 min-w-48">
                                <select wire:model.live="rows.{{ $i }}.product_id" class="input"><option value="">{{ __('Product...') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }}</option>@endforeach</select>
                                @error("rows.$i.product_id")<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                @if ($available[$i] !== null)<p class="text-xs text-gray-500 mt-1">{{ __('Available') }}: {{ $available[$i] }}</p>@endif
                            </div>
                            <div class="w-28"><input wire:model="rows.{{ $i }}.quantity" type="number" min="1" class="input">@error("rows.$i.quantity")<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <button type="button" wire:click="removeRow({{ $i }})" class="btn-secondary btn-sm mt-1.5">✕</button>
                        </div>
                    @endforeach
                </div>
                @error('quantity')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="flex gap-2">
                    <button type="button" wire:click="addRow" class="btn-secondary">+ {{ __('Add product') }}</button>
                    <button type="submit" class="btn-primary">{{ __('Transfer stock') }}</button>
                </div>
            </form>
        </div>
    @endif

    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('Number') }}</th><th class="th">{{ __('Date') }}</th><th class="th">{{ __('From') }}</th><th class="th">{{ __('To') }}</th><th class="th">{{ __('Items') }}</th><th class="th">{{ __('User') }}</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($transfers as $t)
                    <tr>
                        <td class="td font-mono">{{ $t->number }}</td><td class="td">{{ $t->created_at->format('Y-m-d H:i') }}</td>
                        <td class="td">{{ $t->from->name }}</td><td class="td">{{ $t->to->name }}</td>
                        <td class="td">@foreach ($t->items as $it)<div>{{ $it->quantity }} × {{ $it->product->name }}@if($it->batch) <span class="text-gray-400">({{ $it->batch->batch_number }})</span>@endif</div>@endforeach</td>
                        <td class="td">{{ $t->user->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-center text-gray-500 py-8">{{ __('No transfers yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $transfers->links() }}</div>
    </div>
</x-page>
