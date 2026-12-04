<?php

namespace App\Livewire\Master;

use App\Livewire\Crud;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;

class Warehouses extends Crud
{
    protected function modelClass(): string { return Warehouse::class; }
    protected function title(): string { return __('Warehouses'); }
    protected function permission(): string { return 'warehouses'; }
    protected function with(): array { return ['withCount' => 'locations']; }
    protected function searchColumns(): array { return ['name', 'code']; }

    protected function fields(): array
    {
        return [
            'code' => ['label' => __('Code'), 'rules' => 'required|string|max:20|unique:warehouses,code,{id}'],
            'name' => ['label' => __('Name'), 'rules' => 'required|string|max:255'],
            'address' => ['label' => __('Address'), 'rules' => 'nullable|string|max:255'],
            'is_active' => ['label' => __('Active'), 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
        ];
    }

    protected function columns(): array
    {
        return [
            [__('Code'), 'code'], [__('Name'), fn ($w) => $w->name.($w->is_default ? ' ('.__('default').')' : '')],
            [__('Address'), 'address'], [__('Bins'), 'locations_count'],
            [__('Units in stock'), fn ($w) => number_format((int) $w->stockLevels()->sum('quantity'))],
            [__('Status'), fn ($w) => $w->is_active ? __('Active') : __('Inactive')],
        ];
    }

    protected function deleteBlockedReason(Model $model): ?string
    {
        if ($model->is_default) {
            return __('The default warehouse cannot be deleted.');
        }

        return $model->stockLevels()->where('quantity', '>', 0)->exists() ? __('Cannot delete a warehouse that still holds stock.') : null;
    }
}
