<x-page :title="$report['title']" :crumbs="[__('Reports')]">
    <x-slot name="actions">
        <a href="{{ route('reports.index') }}" wire:navigate class="btn-secondary">{{ __('All reports') }}</a>
        @if ($canExport)
            <a href="{{ route('reports.export', [$type, 'csv']) }}?{{ $query }}" class="btn-secondary"><x-icon name="arrow-down-tray" class="h-4 w-4" />{{ __('Export CSV') }}</a>
            <a href="{{ route('reports.export', [$type, 'pdf']) }}?{{ $query }}" class="btn-primary"><x-icon name="document-text" class="h-4 w-4" />{{ __('Export PDF') }}</a>
        @endif
    </x-slot>

    <div class="card p-5">
        <div class="flex flex-wrap gap-3 items-end">
            @if (in_array($type, ['valuation', 'movements', 'expiry'], true))
                <x-field :label="__('Warehouse')"><select wire:model.live="warehouse_id" class="input w-52"><option value="">{{ __('All warehouses') }}</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></x-field>
            @endif
            @if (in_array($type, ['movements', 'sales', 'purchases', 'returns'], true))
                <x-field :label="__('From')"><input wire:model.live="from" type="date" class="input"></x-field>
                <x-field :label="__('To')"><input wire:model.live="to" type="date" class="input"></x-field>
            @endif
            @if ($type === 'movements')
                <x-field :label="__('Type')"><select wire:model.live="movementType" class="input"><option value="">{{ __('In & out') }}</option><option value="in">{{ __('In') }}</option><option value="out">{{ __('Out') }}</option></select></x-field>
            @endif
            @if ($type === 'expiry')
                <x-field :label="__('Expiring within (days)')"><input wire:model.live.debounce.400ms="days" type="number" min="0" class="input w-32"></x-field>
            @endif
            @if ($type === 'low-stock')<p class="text-sm text-slate-500">{{ __('Products at or below their reorder level.') }}</p>@endif
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead><tr>@foreach ($report['headings'] as $h)<th class="th">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shown as $row)
                    <tr class="hover:bg-slate-50/60">@foreach ($row as $c)<td class="td">{{ $c }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($report['headings']) }}" class="td text-center text-slate-500 py-10">{{ __('No data for these filters.') }}</td></tr>
                @endforelse
            </tbody>
            @if ($report['footer'])
                <tfoot class="bg-slate-50"><tr>@foreach ($report['footer'] as $c)<td class="td font-semibold text-slate-800">{{ $c }}</td>@endforeach</tr></tfoot>
            @endif
        </table>
        </div>
        @if (count($report['rows']) > 200)
            <p class="p-3 text-xs text-slate-500">{{ __('Showing the first 200 of :n rows. Export for the full list.', ['n' => count($report['rows'])]) }}</p>
        @endif
    </div>
</x-page>
