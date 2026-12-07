<?php

namespace App\Livewire\Settings;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\BackupService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public const SECTIONS = [
        'company' => ['Company information', 'building-office'],
        'currency' => ['Currency', 'currency-dollar'],
        'taxes' => ['Taxes and fees', 'receipt-percent'],
        'payments' => ['Payment methods', 'credit-card'],
        'invoices' => ['Invoice numbering', 'document-text'],
        'notifications' => ['Notifications', 'bell'],
        'backups' => ['Backup & restore', 'cloud-arrow-up'],
        'activity' => ['Activity log', 'clock'],
    ];

    #[Url]
    public string $section = 'company';

    public array $company = [];

    public array $currency = [];

    public array $tax = [];

    public array $invoice = [];

    public array $alerts = [];

    public array $methods = [];

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
        if (! array_key_exists($this->section, self::SECTIONS)) {
            $this->section = 'company';
        }
        $this->load();
    }

    private function load(): void
    {
        $this->company = [];
        foreach (['name', 'short_name', 'tax_number', 'commercial_register', 'phone', 'email', 'address'] as $k) {
            $this->company[$k] = (string) Setting::get("company.$k", '');
        }
        $this->company['name'] = $this->company['name'] ?: config('app.name');
        $this->currency = ['code' => Setting::get('currency.code'), 'symbol' => Setting::get('currency.symbol'), 'decimals' => (int) Setting::get('currency.decimals')];
        $this->tax = ['name' => Setting::get('tax.name'), 'rate' => Setting::get('tax.rate'), 'prices_include' => (bool) Setting::get('tax.prices_include')];
        $this->invoice = [
            'sales_prefix' => Setting::get('invoice.sales_prefix'), 'purchase_prefix' => Setting::get('invoice.purchase_prefix'),
            'return_prefix' => Setting::get('invoice.return_prefix'), 'padding' => (int) Setting::get('invoice.padding'),
        ];
        $this->alerts = ['low_stock' => (bool) Setting::get('alerts.low_stock'), 'expiry' => (bool) Setting::get('alerts.expiry'), 'orders' => (bool) Setting::get('alerts.orders')];
        $this->methods = Setting::get('payment.methods');
    }

    public function go(string $section): void
    {
        if (array_key_exists($section, self::SECTIONS)) {
            $this->section = $section;
        }
    }

    private function saved(): void
    {
        ActivityLog::record('updated', null, __('Settings updated: :section', ['section' => __(self::SECTIONS[$this->section][0])]));
        session()->flash('status', __('Settings saved.'));
    }

    public function saveCompany(): void
    {
        $d = $this->validate([
            'company.name' => 'required|string|max:150', 'company.short_name' => 'nullable|string|max:30',
            'company.tax_number' => 'nullable|string|max:40', 'company.commercial_register' => 'nullable|string|max:40',
            'company.phone' => 'nullable|string|max:40', 'company.email' => 'nullable|email|max:150', 'company.address' => 'nullable|string|max:255',
        ])['company'];
        foreach ($d as $k => $v) {
            Setting::put("company.$k", $v ?? '');
        }
        $this->saved();
    }

    public function saveCurrency(): void
    {
        $d = $this->validate([
            'currency.code' => 'required|string|max:5', 'currency.symbol' => 'required|string|max:8', 'currency.decimals' => 'required|integer|between:0,4',
        ])['currency'];
        foreach ($d as $k => $v) {
            Setting::put("currency.$k", $k === 'decimals' ? (int) $v : $v);
        }
        $this->saved();
    }

    public function saveTax(): void
    {
        $d = $this->validate(['tax.name' => 'required|string|max:30', 'tax.rate' => 'required|numeric|between:0,100', 'tax.prices_include' => 'boolean'])['tax'];
        Setting::put('tax.name', $d['name']);
        Setting::put('tax.rate', (float) $d['rate']);
        Setting::put('tax.prices_include', (bool) $d['prices_include']);
        $this->saved();
    }

    public function saveInvoice(): void
    {
        $d = $this->validate([
            'invoice.sales_prefix' => 'required|alpha_dash|max:10', 'invoice.purchase_prefix' => 'required|alpha_dash|max:10',
            'invoice.return_prefix' => 'required|alpha_dash|max:10', 'invoice.padding' => 'required|integer|between:3,10',
        ])['invoice'];
        foreach ($d as $k => $v) {
            Setting::put("invoice.$k", $k === 'padding' ? (int) $v : $v);
        }
        $this->saved();
    }

    public function saveAlerts(): void
    {
        foreach ($this->alerts as $k => $v) {
            Setting::put("alerts.$k", (bool) $v);
        }
        $this->saved();
    }

    public function saveMethods(): void
    {
        Setting::put('payment.methods', array_map(fn ($m) => ['key' => $m['key'], 'enabled' => (bool) $m['enabled']], $this->methods));
        $this->saved();
    }

    public function createBackup(BackupService $backups): void
    {
        $backups->create();
        ActivityLog::record('created', null, __('Backup created'));
        session()->flash('status', __('Backup created.'));
    }

    public function deleteBackup(string $name, BackupService $backups): void
    {
        $backups->delete($name);
        session()->flash('status', __('Backup deleted.'));
    }

    public function restoreBackup(string $name, BackupService $backups): void
    {
        $backups->restore($name);
        Setting::forget();
        $this->load();
        ActivityLog::record('restored', null, __('Backup restored: :name', ['name' => $name]));
        session()->flash('status', __('Backup restored. A safety copy of the previous data was saved first.'));
    }

    public function render(BackupService $backups)
    {
        return view('livewire.settings.index', [
            'sections' => self::SECTIONS,
            'backups' => $this->section === 'backups' ? $backups->list() : [],
            'logs' => $this->section === 'activity' ? ActivityLog::with('user')->latest()->latest('id')->take(12)->get() : collect(),
            'system' => ['laravel' => app()->version(), 'php' => PHP_VERSION, 'env' => app()->environment(), 'db' => config('database.default')],
        ]);
    }
}
