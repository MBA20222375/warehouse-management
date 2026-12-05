<?php

namespace App\Livewire\Master;

use App\Livewire\Crud;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;

class Customers extends Crud
{
    protected function modelClass(): string { return Customer::class; }
    protected function title(): string { return __('Customers'); }
    protected function permission(): string { return 'partners'; }
    protected function with(): array { return ['withCount' => 'salesOrders']; }

    protected function fields(): array
    {
        return [
            'name' => ['label' => __('Name'), 'rules' => 'required|string|max:255'],
            'phone' => ['label' => __('Phone'), 'rules' => 'nullable|string|max:50'],
            'email' => ['label' => __('Email'), 'rules' => 'nullable|email|max:255'],
            'address' => ['label' => __('Address'), 'rules' => 'nullable|string|max:255'],
        ];
    }

    protected function columns(): array
    {
        return [[__('Name'), 'name'], [__('Phone'), 'phone'], [__('Email'), 'email'], [__('Address'), 'address'], [__('Orders'), 'sales_orders_count']];
    }

    protected function kpis(): array
    {
        return [
            [__('Total customers'), Customer::count(), null, 'users', 'indigo'],
            [__('Active'), Customer::where('is_active', true)->count(), null, 'check-circle', 'green'],
            [__('Credit balance'), \App\Models\Setting::money((float) Customer::sum('credit_balance'), false), null, 'banknotes', 'purple'],
            [__('Sales orders'), \App\Models\SalesOrder::count(), null, 'shopping-cart', 'orange'],
        ];
    }

    protected function searchColumns(): array { return ['name', 'phone', 'email']; }

    protected function deleteBlockedReason(Model $model): ?string
    {
        return $model->salesOrders()->exists() ? __('Cannot delete a customer that has sales orders.') : null;
    }
}
