{{-- Shared fields for movement / adjustment forms. Expects the StockForm trait data. --}}
<x-field :label="__('Warehouse')" name="warehouse_id">
    <select wire:model.live="warehouse_id" class="input">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
</x-field>
<x-field :label="__('Scan barcode / SKU')" name="code">
    <input wire:model="code" wire:keydown.enter.prevent="lookupCode" type="text" class="input" placeholder="{{ __('Scan then press Enter') }}" autocomplete="off">
</x-field>
<x-field :label="__('Product')" name="product_id" class="lg:col-span-2">
    <select wire:model.live="product_id" class="input">
        <option value="">{{ __('Choose...') }}</option>
        @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }} ({{ $p->stock }})</option>@endforeach
    </select>
    @if ($product && $available !== null)
        <p class="text-xs text-gray-500 mt-1">{{ __('Available in this warehouse') }}: <b>{{ $available }}</b> {{ $product->unitLabel() }}</p>
    @endif
</x-field>
<x-field :label="__('Quantity')" name="quantity"><input wire:model="quantity" type="number" min="1" class="input"></x-field>
<x-field :label="__('Bin')" name="location_id">
    <select wire:model="location_id" class="input">
        <option value="">{{ __('Any / none') }}</option>
        @foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->code }}</option>@endforeach
    </select>
</x-field>
