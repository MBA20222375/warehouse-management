<x-page :title="__('Returns')">
    <x-slot name="actions">
        @can('returns.manage')<a href="{{ route('returns.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" />{{ __('New return') }}</a>@endcan
    </x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <x-kpi :label="__('Pending')" :value="$pending" :unit="__('returns')" icon="clock" tone="purple" />
        <x-kpi :label="__('Purchase returns')" :value="\App\Models\Setting::money($purchaseTotal, false)" :unit="__('this month')" icon="shopping-cart" tone="orange" />
        <x-kpi :label="__('Sales returns')" :value="\App\Models\Setting::money($salesTotal, false)" :unit="__('this month')" icon="shopping-cart" tone="green" />
        <x-kpi :label="__('Returns count')" :value="$count" :unit="__('this month')" icon="document-text" tone="blue" />
        <x-kpi :label="__('Total returns')" :value="\App\Models\Setting::money($monthTotal, false)" :unit="__('this month')" icon="arrow-uturn-left" tone="red" />
    </div>

    <div class="card p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_auto] gap-3 items-end">
            <div><label class="label">{{ __('Search') }}</label>
                <div class="relative"><x-icon name="magnifying-glass" class="h-4 w-4 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400" />
                <input wire:model.live.debounce.300ms="search" type="text" class="input !ps-9" placeholder="{{ __('Search by return number, customer or supplier...') }}"></div></div>
            <div><label class="label">{{ __('From date') }}</label><input wire:model.live="from" type="date" class="input"></div>
            <div><label class="label">{{ __('To date') }}</label><input wire:model.live="to" type="date" class="input"></div>
            <div><label class="label">{{ __('Status') }}</label>
                <select wire:model.live="status" class="input"><option value="">{{ __('All statuses') }}</option>@foreach (['pending', 'completed', 'cancelled'] as $s)<option value="{{ $s }}">{{ __(ucfirst($s)) }}</option>@endforeach</select></div>
            <button wire:click="resetFilters" class="btn-secondary"><x-icon name="arrow-path" class="h-4 w-4" />{{ __('Reset') }}</button>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-4">
            <div class="flex">
                @foreach (['all' => ['All returns', 'document-text'], 'sales' => ['Sales returns', 'shopping-cart'], 'purchase' => ['Purchase returns', 'shopping-bag']] as $key => [$label, $icon])
                    <button wire:click="$set('tab', '{{ $key }}')" class="tab {{ $tab === $key ? 'tab-active' : '' }}">{{ __($label) }}</button>
                @endforeach
            </div>
            <button wire:click="export" class="btn-secondary btn-sm"><x-icon name="arrow-down-tray" class="h-4 w-4" />{{ __('Export CSV') }}</button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead><tr>
                    <th class="th">#</th><th class="th">{{ __('Return no.') }}</th><th class="th">{{ __('Type') }}</th><th class="th">{{ __('Customer / Supplier') }}</th>
                    <th class="th">{{ __('Original document') }}</th><th class="th">{{ __('Date') }}</th><th class="th">{{ __('Settlement') }}</th><th class="th">{{ __('Total') }}</th><th class="th">{{ __('Status') }}</th><th class="th text-end">{{ __('Actions') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($returns as $r)
                        <tr wire:key="ret-{{ $r->id }}" class="hover:bg-slate-50/60">
                            <td class="td text-slate-400">{{ $returns->firstItem() + $loop->index }}</td>
                            <td class="td font-medium"><a href="{{ route('returns.show', $r) }}" wire:navigate class="link">{{ $r->number }}</a></td>
                            <td class="td"><span class="badge {{ $r->isSales() ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-600' }}">{{ $r->isSales() ? __('Sales return') : __('Purchase return') }}</span></td>
                            <td class="td font-medium text-slate-800">{{ $r->partyName() }}</td>
                            <td class="td">{{ $r->originalNumber() ?? '—' }}</td>
                            <td class="td">{{ $r->returned_at->format('Y-m-d') }}</td>
                            <td class="td">{{ $r->settlement === 'credit' ? __('Credit note') : __('Refund') }}</td>
                            <td class="td">{{ \App\Models\Setting::money($r->total) }}</td>
                            <td class="td"><x-status :value="$r->status" /></td>
                            <td class="td">
                                <x-row-actions>
                                    <a href="{{ route('returns.show', $r) }}" wire:navigate class="icon-btn" title="{{ __('View') }}"><x-icon name="eye" class="h-4 w-4" /></a>
                                    @if ($r->isPending() && auth()->user()->can('returns.manage'))
                                        <button wire:click="process({{ $r->id }})" wire:confirm="{{ __('Process this return and update stock?') }}" class="icon-btn" title="{{ __('Process') }}"><x-icon name="check" class="h-4 w-4" /></button>
                                        <button wire:click="cancel({{ $r->id }})" wire:confirm="{{ __('Cancel this return?') }}" class="icon-btn icon-btn-danger" title="{{ __('Cancel') }}"><x-icon name="x-mark" class="h-4 w-4" /></button>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="td text-center text-slate-500 py-10">{{ __('No returns found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex items-center">
            <div class="ps-4 flex items-center gap-2 text-xs text-slate-500">{{ __('Show') }}
                <select wire:model.live="perPage" class="input !w-20 !py-1"><option>10</option><option>25</option><option>50</option></select></div>
            <div class="flex-1">{{ $returns->links() }}</div>
        </div>
    </div>
</x-page>
