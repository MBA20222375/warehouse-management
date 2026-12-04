<x-page :title="__('Purchase orders')">
    <x-slot name="actions">
        @can('purchases.manage')<a href="{{ route('purchase-orders.create') }}" wire:navigate class="btn-primary">+ {{ __('New purchase order') }}</a>@endcan
    </x-slot>
    <div class="flex gap-3">
        <select wire:model.live="status" class="input w-48"><option value="">{{ __('All statuses') }}</option>@foreach (['draft','ordered','partial','received','cancelled'] as $s)<option value="{{ $s }}">{{ __(ucfirst($s)) }}</option>@endforeach</select>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="th">{{ __('Number') }}</th><th class="th">{{ __('Supplier') }}</th><th class="th">{{ __('Warehouse') }}</th><th class="th">{{ __('Status') }}</th><th class="th text-end">{{ __('Lines') }}</th><th class="th text-end">{{ __('Total') }}</th><th class="th">{{ __('Expected') }}</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($orders as $o)
                    <tr>
                        <td class="td font-mono"><a href="{{ route('purchase-orders.show', $o) }}" wire:navigate class="link">{{ $o->number }}</a></td>
                        <td class="td">{{ $o->supplier->name }}</td><td class="td">{{ $o->warehouse->name }}</td>
                        <td class="td"><x-status :value="$o->status" /></td>
                        <td class="td text-end">{{ $o->items->count() }}</td><td class="td text-end">{{ number_format($o->total(), 2) }}</td>
                        <td class="td">{{ $o->expected_at?->format('Y-m-d') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td text-center text-gray-500 py-8">{{ __('No purchase orders yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="p-4">{{ $orders->links() }}</div>
    </div>
</x-page>
