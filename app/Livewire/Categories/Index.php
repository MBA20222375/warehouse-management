<?php

namespace App\Livewire\Categories;

use App\Models\Category;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:categories,name,'.($this->editingId ?? 'NULL'),
            'description' => 'nullable|string|max:255',
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        Category::updateOrCreate(['id' => $this->editingId], $data);

        $this->reset(['editingId', 'name', 'description']);
        session()->flash('status', 'Category saved.');
    }

    public function edit(Category $category): void
    {
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
    }

    public function delete(Category $category): void
    {
        if ($category->products()->exists()) {
            session()->flash('error', 'Cannot delete a category that has products.');

            return;
        }

        $category->delete();
        session()->flash('status', 'Category deleted.');
    }

    public function render()
    {
        return view('livewire.categories.index', [
            'categories' => Category::withCount('products')->orderBy('name')->paginate(10),
        ]);
    }
}
