<?php

namespace App\Livewire\Master;

use App\Livewire\Crud;
use App\Models\Category;
use Illuminate\Database\Eloquent\Model;

class Categories extends Crud
{
    protected function modelClass(): string { return Category::class; }
    protected function title(): string { return __('Categories'); }
    protected function permission(): string { return 'catalog'; }
    protected function with(): array { return ['withCount' => 'products']; }

    protected function fields(): array
    {
        return [
            'name' => ['label' => __('Name'), 'rules' => 'required|string|max:255|unique:categories,name,{id}'],
            'description' => ['label' => __('Description'), 'rules' => 'nullable|string|max:255'],
        ];
    }

    protected function columns(): array
    {
        return [[__('Name'), 'name'], [__('Description'), 'description'], [__('Products'), 'products_count']];
    }

    protected function deleteBlockedReason(Model $model): ?string
    {
        return $model->products()->exists() ? __('Cannot delete a category that has products.') : null;
    }
}
