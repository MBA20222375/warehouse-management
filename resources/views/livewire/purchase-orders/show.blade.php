<x-page :title="__('Purchase order').' '.$order->number" width="max-w-6xl">
    <x-slot name="actions">
        @can('purchases.manage')
            @if ($order->status === 'draft')
                <a href="{{ route('purchase-orders.edit', $order) }}" wire:navigate class="btn-secondary">{{ __('Edit') }}</a>
                <button wire:click="markOrdered" class="btn-primary">{{ __('Mark as ordered') }}</button>
                <button wire:click="delete" wire:confirm="{{ __('Are you sure?') }}" class="btn-danger">{{ __('Delete') }}</button>
            @endif
            @if (in_array($order->status, ['draft', 'ordered']))
                <button wire:click="cancel" wire:confirm="{{ __('Are you sure?') }}" class="btn-secondary">{{ __('Cancel order') }}</button>
            @endif
        @endcan
    </x-slot>

    <div class="card p-5 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
        <div><p class="text-gray-500">{{ __('Supplier') }}</p><p class="font-medium">{{ $order->supplier->name }}</p></div>
        <div><p class="text-gray-500">{{ __('Warehouse') }}</p><p class="font-medium">{{ $order->warehouse->name }}</p></div>
        <div><p class="text-gray-500">{{ __('Status') }}</p><x-status :value="$order->status" /></div>
        <div><p class="text-gray-500">{{ __('Total') }}</p><p class="font-medium">{{ number_format($order->total(), 2) }}</p></div>
        <div><p class="text-gray-500">{{ __('Expected date') }}</p><p class="font-medium">{{ $order->expected_at?->format('Y-m-d') ?? '—' }}</p></div>
        <div><p class="text-gray-500">{{ __('Created by') }}</p><p class="font-medium">{{ $order->user->name }}</p></div>
        <div class="col-span-2"><p class="text-gray-500">{{ __('Notes') }}</p><p class="font-medium">{{ $order->notes ?: '—' }}</p></div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-3 border-b font-semibold">{{ $order->isReceivable() ? __('Lines and receiving') : __('Lines') }}</div>
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr>
                <th class="th">{{ __('Product') }}</th><th class="th text-end">{{ __('Ordered') }}</th><th class="th text-end">{{ __('Received') }}</th><th class="th text-end">{{ __('Unit cost') }}</th>
                @if ($order->isReceivable() && auth()->user()->can('purchases.receive'))
                    <th class="th w-28">{{ __('Receive now') }}</th><th class="th">{{ __('Batch') }}</th><th class="th">{{ __('Expiry') }}</th><th class="th">{{ __('Bin') }}</th>
                @endif
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($order->items as $item)
                    <tr wire:key="item-{{ $item->id }}">
                        <td class="td font-medium">{{ $item->product->name }}<span class="block text-xs text-gray-400 font-mono">{{ $item->product->sku }}</span></td>
                        <td class="td text-end">{{ $item->quantity }} {{ $item->unit?->symbol }}</td>
                        <td class="td text-end">{{ $item->received_quantity }}</td>
                        <td class="td text-end">{{ number_format((float) $item->unit_cost, 2) }}</td>
                        @if ($order->isReceivable() && auth()->user()->can('purchases.receive'))
                            <td class="td"><input wire:model="receive.{{ $item->id }}.quantity" type="number" min="0" max="{{ $item->remaining() }}" class="input"></td>
                            <td class="td">@if ($item->product->track_batches)<input wire:model="receive.{{ $item->id }}.batch_number" type="text" class="input" placeholder="LOT-001">@else<span class="text-gray-300">—</span>@endif</td>
                            <td class="td">@if ($item->product->has_expiry)<input wire:model="receive.{{ $item->id }}.expires_at" type="date" class="input">@else<span class="text-gray-300">—</span>@endif</td>
                            <td class="td"><select wire:model="receive.{{ $item->id }}.location_id" class="input"><option value="">—</option>@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->code }}</option>@endforeach</select></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        @if ($order->isReceivable() && auth()->user()->can('purchases.receive'))
            <div class="p-4 border-t flex items-center gap-3">
                <button wire:click="receiveGoods" class="btn-primary">{{ __('Receive goods') }}</button>
                <p class="text-sm text-gray-500">{{ __('Partial deliveries are fine: receive what arrived, the rest stays open.') }}</p>
            </div>
        @endif
    </div>
</x-page>
