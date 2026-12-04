<x-page :title="__('Sales orders')">
    <x-slot name="actions">
        @can('sales.manage')<a href="{{ route('sales-orders.create') }}" wire:navigate class="btn-primary">+ {{ __('New sales order') }}</a>@endcan
    </x-slot>
    <div class="flex gap-3">
        <select wire:model.live="status" class="input w-48"><option value="">{{ __('All statuses') }}</option>@foreach (['draft','ordered','partial','received','cancelled'] as $s)<option value="{{ $s }}">{{ __(ucfirst($s)) }}</option>@endforeach</select>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200">
            <tbody class="divide-y divide-gray-100">
                @forelse ($orders as $o)
                    <tr>
                        <td class="td font-mono"><a href="{{ route('sales-orders.show', $o) }}" wire:navigate class="link">{{ $o->number }}</a></td>
                        <td class="td">{{ $o->customer->name }}</td><td class="td">{{ $o->warehouse->name }}</td>
                        <td class="td"><x-status :value="$o->status" /></td>
                        <td class="td text-end">{{ $o->items->count() }}</td><td class="td text-end">{{ number_format($o->total(), 2) }}</td>
                        
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-center text-gray-500 py-8">{{ __('No sales orders yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="p-4">{{ $orders->links() }}</div>
    </div>
</x-page>
