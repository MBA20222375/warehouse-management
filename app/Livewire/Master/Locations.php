<?php

namespace App\Livewire\Master;

use App\Livewire\Crud;
use App\Models\Location;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;

class Locations extends Crud
{
    protected function modelClass(): string { return Location::class; }
    protected function title(): string { return __('Bins / locations'); }
    protected function permission(): string { return 'warehouses'; }
    protected function with(): array { return ['with' => 'warehouse']; }
    protected function searchColumns(): array { return ['code', 'description']; }
    protected function orderBy(): string { return 'code'; }

    protected function fields(): array
    {
        return [
            'warehouse_id' => ['label' => __('Warehouse'), 'type' => 'select', 'rules' => 'required|exists:warehouses,id', 'options' => Warehouse::orderBy('name')->pluck('name', 'id')->all()],
            'code' => ['label' => __('Bin code'), 'rules' => 'required|string|max:30', 'hint' => __('e.g. A-01-03 (aisle, rack, shelf)')],
            'description' => ['label' => __('Description'), 'rules' => 'nullable|string|max:255'],
        ];
    }

    protected function rules(): array
    {
        $rules = parent::rules();
        $rules['form.code'] = [
            'required', 'string', 'max:30',
            \Illuminate\Validation\Rule::unique('locations', 'code')
                ->where('warehouse_id', $this->form['warehouse_id'] ?? null)
                ->ignore($this->editingId),
        ];

        return $rules;
    }

    protected function columns(): array
    {
        return [
            [__('Bin code'), 'code'], [__('Warehouse'), 'warehouse.name'], [__('Description'), 'description'],
            [__('Units in stock'), fn ($l) => number_format((int) \App\Models\StockLevel::where('location_id', $l->id)->sum('quantity'))],
        ];
    }

    protected function deleteBlockedReason(Model $model): ?string
    {
        return \App\Models\StockLevel::where('location_id', $model->id)->where('quantity', '>', 0)->exists() ? __('Cannot delete a bin that still holds stock.') : null;
    }
}
