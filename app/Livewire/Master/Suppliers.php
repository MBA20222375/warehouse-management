<?php

namespace App\Livewire\Master;

use App\Livewire\Crud;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

class Suppliers extends Crud
{
    protected function modelClass(): string { return Supplier::class; }
    protected function title(): string { return __('Suppliers'); }
    protected function permission(): string { return 'partners'; }
    protected function with(): array { return ['withCount' => 'products']; }

    protected function fields(): array
    {
        return [
            'name' => ['label' => __('Name'), 'rules' => 'required|string|max:255'],
            'contact_name' => ['label' => __('Contact person'), 'rules' => 'nullable|string|max:255'],
            'phone' => ['label' => __('Phone'), 'rules' => 'nullable|string|max:50'],
            'email' => ['label' => __('Email'), 'rules' => 'nullable|email|max:255'],
            'address' => ['label' => __('Address'), 'rules' => 'nullable|string|max:255'],
        ];
    }

    protected function columns(): array
    {
        return [[__('Name'), 'name'], [__('Contact person'), 'contact_name'], [__('Phone'), 'phone'], [__('Email'), 'email'], [__('Products'), 'products_count']];
    }

    protected function kpis(): array
    {
        return [
            [__('Total suppliers'), Supplier::count(), null, 'truck', 'indigo'],
            [__('Active'), Supplier::where('is_active', true)->count(), null, 'check-circle', 'green'],
            [__('Balance due'), \App\Models\Setting::money((float) Supplier::sum('credit_balance'), false), null, 'banknotes', 'orange'],
            [__('Purchase orders'), \App\Models\PurchaseOrder::count(), null, 'clipboard-document-list', 'purple'],
        ];
    }

    protected function searchColumns(): array { return ['name', 'contact_name', 'phone', 'email']; }

    protected function deleteBlockedReason(Model $model): ?string
    {
        return $model->purchaseOrders()->exists() ? __('Cannot delete a supplier that has purchase orders.') : null;
    }
}
