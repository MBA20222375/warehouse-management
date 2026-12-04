<x-page :title="$product ? __('Edit product') : __('New product')" width="max-w-4xl">
    <div class="card p-6">
        <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-field :label="__('SKU').' *'" name="sku"><input wire:model="sku" type="text" class="input" placeholder="EL-001"></x-field>
            <x-field :label="__('Name').' *'" name="name"><input wire:model="name" type="text" class="input"></x-field>
            <x-field :label="__('Barcode')" name="barcode">
                <div class="flex gap-2">
                    <input wire:model="barcode" type="text" class="input" placeholder="{{ __('Scan or type') }}">
                    <button type="button" wire:click="generateBarcode" class="btn-secondary whitespace-nowrap">{{ __('Generate') }}</button>
                </div>
            </x-field>
            <x-field :label="__('Description')" name="description"><input wire:model="description" type="text" class="input"></x-field>
            <x-field :label="__('Category').' *'" name="category_id">
                <select wire:model="category_id" class="input">
                    <option value="">{{ __('Choose...') }}</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </x-field>
            <x-field :label="__('Supplier')" name="supplier_id">
                <select wire:model="supplier_id" class="input">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </x-field>
            <x-field :label="__('Unit of measure')" name="unit_id" :hint="__('Pick a unit, or type a free label below.')">
                <select wire:model="unit_id" class="input">
                    <option value="">{{ __('Custom label') }}</option>
                    @foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->symbol }})</option>@endforeach
                </select>
            </x-field>
            <x-field :label="__('Unit label')" name="unit"><input wire:model="unit" type="text" class="input" placeholder="piece, box, kg..."></x-field>
            <x-field :label="__('Cost')" name="cost"><input wire:model="cost" type="number" step="0.01" min="0" class="input"></x-field>
            <x-field :label="__('Sale price')" name="price"><input wire:model="price" type="number" step="0.01" min="0" class="input"></x-field>
            <x-field :label="__('Reorder level')" name="reorder_level" :hint="__('Alert shows when stock is at or below this.')"><input wire:model="reorder_level" type="number" min="0" class="input"></x-field>
            <x-field :label="__('Reorder target quantity')" name="reorder_quantity" :hint="__('Stock level to order back up to. Leave 0 for twice the reorder level.')"><input wire:model="reorder_quantity" type="number" min="0" class="input"></x-field>

            <div class="sm:col-span-2 flex flex-wrap gap-6 text-sm text-gray-700">
                <label class="flex items-center gap-2"><input wire:model="track_batches" type="checkbox" class="rounded border-gray-300"> {{ __('Track batches / lots') }}</label>
                <label class="flex items-center gap-2"><input wire:model="has_expiry" type="checkbox" class="rounded border-gray-300"> {{ __('Has expiry date') }}</label>
                <label class="flex items-center gap-2"><input wire:model="is_active" type="checkbox" class="rounded border-gray-300"> {{ __('Active') }}</label>
            </div>

            @unless ($product)
                <div class="sm:col-span-2 border-t pt-4">
                    <h3 class="font-semibold mb-3">{{ __('Opening stock') }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-field :label="__('Quantity')" name="opening_quantity"><input wire:model="opening_quantity" type="number" min="0" class="input"></x-field>
                        <x-field :label="__('Warehouse')" name="opening_warehouse_id">
                            <select wire:model="opening_warehouse_id" class="input">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
                        </x-field>
                        @if ($track_batches || $has_expiry)
                            <x-field :label="__('Batch number')" name="opening_batch"><input wire:model="opening_batch" type="text" class="input"></x-field>
                            @if ($has_expiry)
                                <x-field :label="__('Expiry date')" name="opening_expiry"><input wire:model="opening_expiry" type="date" class="input"></x-field>
                            @endif
                        @endif
                    </div>
                </div>
            @endunless

            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="btn-primary">{{ $product ? __('Update') : __('Create') }}</button>
                <a href="{{ route('products.index') }}" wire:navigate class="btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-page>
