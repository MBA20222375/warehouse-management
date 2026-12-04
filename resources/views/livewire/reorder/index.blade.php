<x-page :title="__('Reorder suggestions')">
    <x-slot name="actions">
        @can('purchases.manage')
            @if ($rows->isNotEmpty())<button wire:click="createOrders" wire:confirm="{{ __('Create one draft purchase order per supplier?') }}" class="btn-primary">{{ __('Create draft purchase orders') }}</button>@endif
        @endcan
    </x-slot>
    <p class="text-sm text-gray-500">{{ __('Products at or below their reorder level. The suggestion tops stock up to the reorder target, counting goods already on order.') }}</p>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('Product') }}</th><th class="th">{{ __('Supplier') }}</th><th class="th text-end">{{ __('On hand') }}</th><th class="th text-end">{{ __('Reorder level') }}</th><th class="th text-end">{{ __('On order') }}</th><th class="th text-end">{{ __('Suggested qty') }}</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($rows as $r)
                    <tr>
                        <td class="td font-medium"><a href="{{ route('products.show', $r['product']) }}" wire:navigate class="link">{{ $r['product']->name }}</a><span class="block text-xs text-gray-400 font-mono">{{ $r['product']->sku }}</span></td>
                        <td class="td">{{ $r['product']->supplier?->name ?? '—' }}</td>
                        <td class="td text-end text-red-600 font-medium">{{ $r['on_hand'] }}</td>
                        <td class="td text-end">{{ $r['product']->reorder_level }}</td>
                        <td class="td text-end">{{ $r['incoming'] }}</td>
                        <td class="td text-end font-semibold">{{ $r['suggested'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-center text-gray-500 py-8">{{ __('All stock levels are healthy.') }}</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>
</x-page>
