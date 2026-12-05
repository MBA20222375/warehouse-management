@php
$toggle = fn ($model) => 'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition';
@endphp
<x-page :title="__('Settings')" :crumbs="[]">
    <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-5 items-start">
        {{-- Main area (right in RTL) --}}
        <div class="space-y-5 lg:order-1 order-2">
            @if ($section === 'company')
                <form wire:submit="saveCompany" class="card p-6">
                    <h3 class="card-title">{{ __('Company information') }}</h3>
                    <p class="text-sm text-slate-500 mb-5">{{ __('Basic information about the company') }}</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-field :label="__('Company name').' *'" name="company.name"><input wire:model="company.name" class="input"></x-field>
                        <x-field :label="__('Short name')" name="company.short_name"><input wire:model="company.short_name" class="input"></x-field>
                        <x-field :label="__('Tax number')" name="company.tax_number"><input wire:model="company.tax_number" class="input"></x-field>
                        <x-field :label="__('Commercial register')" name="company.commercial_register"><input wire:model="company.commercial_register" class="input"></x-field>
                        <x-field :label="__('Phone')" name="company.phone"><input wire:model="company.phone" class="input"></x-field>
                        <x-field :label="__('Email')" name="company.email"><input wire:model="company.email" type="email" class="input" dir="ltr"></x-field>
                        <x-field :label="__('Address')" name="company.address" class="md:col-span-2"><input wire:model="company.address" class="input"></x-field>
                    </div>
                    <button type="submit" class="btn-primary mt-5"><x-icon name="check" class="h-4 w-4" />{{ __('Save changes') }}</button>
                </form>
                <div class="card p-6">
                    <h3 class="card-title mb-4">{{ __('System information') }}</h3>
                    <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        <div><dt class="label">Laravel</dt><dd class="font-medium" dir="ltr">{{ $system['laravel'] }}</dd></div>
                        <div><dt class="label">PHP</dt><dd class="font-medium" dir="ltr">{{ $system['php'] }}</dd></div>
                        <div><dt class="label">{{ __('Environment') }}</dt><dd><span class="badge bg-emerald-50 text-emerald-700">{{ $system['env'] }}</span></dd></div>
                        <div><dt class="label">{{ __('Database') }}</dt><dd class="font-medium">{{ $system['db'] }}</dd></div>
                    </dl>
                </div>

            @elseif ($section === 'currency')
                <form wire:submit="saveCurrency" class="card p-6">
                    <h3 class="card-title mb-5">{{ __('Currency settings') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <x-field :label="__('Currency code')" name="currency.code"><input wire:model="currency.code" class="input" dir="ltr"></x-field>
                        <x-field :label="__('Currency symbol')" name="currency.symbol"><input wire:model="currency.symbol" class="input"></x-field>
                        <x-field :label="__('Decimal places')" name="currency.decimals"><select wire:model="currency.decimals" class="input">@foreach ([0, 1, 2, 3, 4] as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach</select></x-field>
                    </div>
                    <p class="text-sm text-slate-500 mt-4">{{ __('Preview') }}: <b>{{ number_format(1250.5, (int) $currency['decimals']) }} {{ $currency['symbol'] }}</b></p>
                    <button type="submit" class="btn-primary mt-5"><x-icon name="check" class="h-4 w-4" />{{ __('Save') }}</button>
                </form>

            @elseif ($section === 'taxes')
                <form wire:submit="saveTax" class="card p-6">
                    <h3 class="card-title mb-5">{{ __('Taxes and fees') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-field :label="__('Tax name')" name="tax.name"><input wire:model="tax.name" class="input"></x-field>
                        <x-field :label="__('Default tax rate (%)')" name="tax.rate"><input wire:model="tax.rate" type="number" step="0.01" class="input"></x-field>
                    </div>
                    <label class="flex items-center gap-2 text-sm mt-4"><input wire:model="tax.prices_include" type="checkbox" class="rounded"> {{ __('Prices already include tax') }}</label>
                    <button type="submit" class="btn-primary mt-5"><x-icon name="check" class="h-4 w-4" />{{ __('Save') }}</button>
                </form>

            @elseif ($section === 'payments')
                <form wire:submit="saveMethods" class="card p-6">
                    <h3 class="card-title mb-5">{{ __('Payment methods') }}</h3>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($methods as $i => $m)
                            <li class="flex items-center justify-between py-3">
                                <span class="flex items-center gap-3 text-sm font-medium text-slate-700"><x-icon :name="['cash' => 'banknotes', 'bank_transfer' => 'building-office', 'credit_card' => 'credit-card', 'cheque' => 'document-text'][$m['key']] ?? 'wallet'" class="h-5 w-5 text-slate-400" />{{ __(ucfirst(str_replace('_', ' ', $m['key']))) }}</span>
                                <label class="relative inline-flex items-center cursor-pointer"><input type="checkbox" wire:model="methods.{{ $i }}.enabled" class="sr-only peer">
                                    <span class="w-11 h-6 bg-slate-200 rounded-full peer-checked:bg-indigo-600 transition after:content-[''] after:absolute after:top-0.5 after:start-0.5 after:h-5 after:w-5 after:bg-white after:rounded-full after:transition peer-checked:after:translate-x-5 rtl:peer-checked:after:-translate-x-5"></span></label>
                            </li>
                        @endforeach
                    </ul>
                    <button type="submit" class="btn-primary mt-5"><x-icon name="check" class="h-4 w-4" />{{ __('Save') }}</button>
                </form>

            @elseif ($section === 'invoices')
                <form wire:submit="saveInvoice" class="card p-6">
                    <h3 class="card-title mb-5">{{ __('Invoice numbering') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-field :label="__('Sales order prefix')" name="invoice.sales_prefix"><input wire:model.live="invoice.sales_prefix" class="input" dir="ltr"></x-field>
                        <x-field :label="__('Purchase order prefix')" name="invoice.purchase_prefix"><input wire:model.live="invoice.purchase_prefix" class="input" dir="ltr"></x-field>
                        <x-field :label="__('Return prefix')" name="invoice.return_prefix"><input wire:model.live="invoice.return_prefix" class="input" dir="ltr"></x-field>
                        <x-field :label="__('Number length')" name="invoice.padding"><input wire:model.live="invoice.padding" type="number" min="3" max="10" class="input"></x-field>
                    </div>
                    <p class="text-sm text-slate-500 mt-4" dir="ltr">{{ $invoice['sales_prefix'] }}-{{ str_pad('123', (int) $invoice['padding'] ?: 6, '0', STR_PAD_LEFT) }} &nbsp;·&nbsp; {{ $invoice['purchase_prefix'] }}-{{ str_pad('45', (int) $invoice['padding'] ?: 6, '0', STR_PAD_LEFT) }} &nbsp;·&nbsp; {{ $invoice['return_prefix'] }}-{{ str_pad('7', (int) $invoice['padding'] ?: 6, '0', STR_PAD_LEFT) }}</p>
                    <button type="submit" class="btn-primary mt-5"><x-icon name="check" class="h-4 w-4" />{{ __('Save') }}</button>
                </form>

            @elseif ($section === 'notifications')
                <form wire:submit="saveAlerts" class="card p-6">
                    <h3 class="card-title mb-5">{{ __('Notification settings') }}</h3>
                    <ul class="divide-y divide-slate-100">
                        @foreach (['low_stock' => ['Low stock alerts', 'Notify managers when a product reaches its reorder level'], 'expiry' => ['Expiry alerts', 'Notify managers about batches that expire soon'], 'orders' => ['Order updates', 'Notify managers about new orders']] as $key => [$t, $d])
                            <li class="flex items-center justify-between py-3">
                                <div><p class="text-sm font-medium text-slate-800">{{ __($t) }}</p><p class="text-xs text-slate-500">{{ __($d) }}</p></div>
                                <label class="relative inline-flex items-center cursor-pointer"><input type="checkbox" wire:model="alerts.{{ $key }}" class="sr-only peer">
                                    <span class="w-11 h-6 bg-slate-200 rounded-full peer-checked:bg-indigo-600 transition after:content-[''] after:absolute after:top-0.5 after:start-0.5 after:h-5 after:w-5 after:bg-white after:rounded-full after:transition peer-checked:after:translate-x-5 rtl:peer-checked:after:-translate-x-5"></span></label>
                            </li>
                        @endforeach
                    </ul>
                    <button type="submit" class="btn-primary mt-5"><x-icon name="check" class="h-4 w-4" />{{ __('Save') }}</button>
                </form>

            @elseif ($section === 'backups')
                <div class="card overflow-hidden">
                    <div class="p-6 flex items-center justify-between">
                        <div><h3 class="card-title">{{ __('Backup & restore') }}</h3><p class="text-sm text-slate-500">{{ __('Backups contain all data and are stored on the server.') }}</p></div>
                        <button wire:click="createBackup" wire:loading.attr="disabled" class="btn-primary"><x-icon name="cloud-arrow-up" class="h-4 w-4" />{{ __('Create backup now') }}</button>
                    </div>
                    <table class="min-w-full border-t border-slate-100">
                        <thead><tr><th class="th">{{ __('File') }}</th><th class="th">{{ __('Date') }}</th><th class="th">{{ __('Size') }}</th><th class="th text-end">{{ __('Actions') }}</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($backups as $b)
                                <tr wire:key="bk-{{ $b['name'] }}">
                                    <td class="td font-mono text-xs" dir="ltr">{{ $b['name'] }}</td>
                                    <td class="td">{{ \Illuminate\Support\Carbon::createFromTimestamp($b['time'])->format('Y-m-d H:i') }}</td>
                                    <td class="td">{{ number_format($b['size'] / 1024, 1) }} KB</td>
                                    <td class="td"><x-row-actions>
                                        <a href="{{ route('settings.backup.download', $b['name']) }}" class="icon-btn" title="{{ __('Download') }}"><x-icon name="arrow-down-tray" class="h-4 w-4" /></a>
                                        <button wire:click="restoreBackup('{{ $b['name'] }}')" wire:confirm="{{ __('Restore this backup? Current data will be replaced.') }}" class="icon-btn" title="{{ __('Restore') }}"><x-icon name="arrow-path" class="h-4 w-4" /></button>
                                        <button wire:click="deleteBackup('{{ $b['name'] }}')" wire:confirm="{{ __('Delete this backup?') }}" class="icon-btn icon-btn-danger" title="{{ __('Delete') }}"><x-icon name="trash" class="h-4 w-4" /></button>
                                    </x-row-actions></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="td text-center text-slate-500 py-8">{{ __('No backups yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            @elseif ($section === 'activity')
                <div class="card overflow-hidden">
                    <div class="p-6 flex items-center justify-between"><h3 class="card-title">{{ __('Activity log') }}</h3><a href="{{ route('activity.index') }}" wire:navigate class="link text-sm">{{ __('Open the full log') }}</a></div>
                    <table class="min-w-full border-t border-slate-100">
                        <thead><tr><th class="th">{{ __('Time') }}</th><th class="th">{{ __('User') }}</th><th class="th">{{ __('Description') }}</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($logs as $l)
                                <tr><td class="td whitespace-nowrap text-slate-500">{{ $l->created_at->format('Y-m-d H:i') }}</td><td class="td">{{ $l->user?->name ?? '—' }}</td><td class="td">{{ $l->description }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Section list --}}
        <div class="card p-4 lg:order-2 order-1">
            <h3 class="card-title px-2 py-2">{{ __('System settings') }}</h3>
            <nav class="space-y-1 mt-1">
                @foreach ($sections as $key => [$label, $icon])
                    <button wire:click="go('{{ $key }}')" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm {{ $section === $key ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-600 hover:bg-slate-50' }}">
                        <span>{{ __($label) }}</span><x-icon :name="$icon" class="h-5 w-5 {{ $section === $key ? '' : 'text-slate-400' }}" />
                    </button>
                @endforeach
                <a href="{{ route('users.index') }}" wire:navigate class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-600 hover:bg-slate-50"><span>{{ __('Users & permissions') }}</span><x-icon name="users" class="h-5 w-5 text-slate-400" /></a>
                <a href="{{ route('warehouses.index') }}" wire:navigate class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-600 hover:bg-slate-50"><span>{{ __('Warehouses') }}</span><x-icon name="building-storefront" class="h-5 w-5 text-slate-400" /></a>
            </nav>
        </div>
    </div>
</x-page>
