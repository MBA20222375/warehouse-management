<?php

namespace App\Livewire\Master;

use App\Livewire\Crud;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;

class Units extends Crud
{
    protected function modelClass(): string { return Unit::class; }
    protected function title(): string { return __('Units of measure'); }
    protected function permission(): string { return 'catalog'; }
    protected function with(): array { return ['with' => 'baseUnit']; }

    protected function fields(): array
    {
        return [
            'name' => ['label' => __('Name'), 'rules' => 'required|string|max:50|unique:units,name,{id}'],
            'symbol' => ['label' => __('Symbol'), 'rules' => 'required|string|max:20'],
            'base_unit_id' => ['label' => __('Base unit'), 'type' => 'select', 'rules' => 'nullable|exists:units,id', 'options' => Unit::orderBy('name')->pluck('name', 'id')->all(), 'hint' => __('Leave empty for a base unit such as piece or kg.')],
            'factor' => ['label' => __('Quantity of base unit'), 'type' => 'number', 'rules' => 'required|integer|min:1', 'default' => 1, 'hint' => __('e.g. 12 for a dozen box of pieces.')],
        ];
    }

    protected function columns(): array
    {
        return [
            [__('Name'), 'name'], [__('Symbol'), 'symbol'],
            [__('Equals'), fn ($u) => $u->baseUnit ? $u->factor.' '.$u->baseUnit->symbol : __('Base unit')],
        ];
    }

    protected function deleteBlockedReason(Model $model): ?string
    {
        return \App\Models\Product::where('unit_id', $model->id)->exists() ? __('Cannot delete a unit that is used by products.') : null;
    }
}
