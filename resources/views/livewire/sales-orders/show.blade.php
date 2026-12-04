<x-page :title="__('Sales order').' '.$order->number" width="max-w-6xl">
    <x-slot name="actions">
        @can('sales.manage')
            @if ($order->status === 'draft')
                <a href="{{ route('sales-orders.edit', $order) }}" wire:navigate class="btn-secondary">{{ __('Edit') }}</a>
                <button wire:click="confirm" class="btn-primary">{{ __('Confirm order') }}</button>
                <button wire:click="delete" wire:confirm="{{ __('Are you sure?') }}" class="btn-danger">{{ __('Delete') }}</button>
            @endif
            @if (in_array($order->status, ['draft', 'confirmed']))
                <button wire:click="cancel" wire:confirm="{{ __('Are you sure?') }}" class="btn-secondary">{{ __('Cancel order') }}</button>
            @endif
        @endcan
        <button type="button" onclick="window.print()" class="btn-secondary no-print">{{ __('Print') }}</button>
    </x-slot>

    <div class="card p-5 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
        <div><p class="text-gray-500">{{ __('Customer') }}</p><p class="font-medium">{{ $order->customer->name }}</p><p class="text-xs text-gray-500">{{ $order->customer->phone }}</p></div>
        <div><p class="text-gray-500">{{ __('Ship from warehouse') }}</p><p class="font-medium">{{ $order->warehouse->name }}</p></div>
        <div><p class="text-gray-500">{{ __('Status') }}</p><x-status :value="$order->status" /></div>
        <div><p class="text-gray-500">{{ __('Total') }}</p><p class="font-medium">{{ number_format($order->total(), 2) }}</p></div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-3 border-b font-semibold">{{ $order->isDispatchable() ? __('Lines and dispatch') : __('Lines') }}</div>
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr>
                <th class="th">{{ __('Product') }}</th><th class="th text-end">{{ __('Ordered') }}</th><th class="th text-end">{{ __('Dispatched') }}</th><th class="th text-end">{{ __('Unit price') }}</th>
                @if ($order->isDispatchable() && auth()->user()->can('sales.dispatch'))<th class="th text-end">{{ __('In stock here') }}</th><th class="th w-28">{{ __('Dispatch now') }}</th>@endif
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($order->items as $item)
                    <tr wire:key="sitem-{{ $item->id }}">
                        <td class="td font-medium">{{ $item->product->name }}<span class="block text-xs text-gray-400 font-mono">{{ $item->product->sku }}</span></td>
                        <td class="td text-end">{{ $item->quantity }} {{ $item->unit?->symbol }}</td>
                        <td class="td text-end">{{ $item->dispatched_quantity }}</td>
                        <td class="td text-end">{{ number_format((float) $item->unit_price, 2) }}</td>
                        @if ($order->isDispatchable() && auth()->user()->can('sales.dispatch'))
                            <td class="td text-end {{ $available[$item->id] < $item->remaining() * $item->unit_factor ? 'text-red-600 font-medium' : '' }}">{{ $available[$item->id] }}</td>
                            <td class="td"><input wire:model="dispatch.{{ $item->id }}" type="number" min="0" max="{{ $item->remaining() }}" class="input"></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        @if ($order->isDispatchable() && auth()->user()->can('sales.dispatch'))
            <div class="p-4 border-t flex items-center gap-3 no-print">
                <button wire:click="dispatchGoods" class="btn-primary">{{ __('Dispatch goods') }}</button>
                <p class="text-sm text-gray-500">{{ __('Stock is taken from the earliest-expiring batches first.') }}</p>
            </div>
        @endif
    </div>
</x-page>
