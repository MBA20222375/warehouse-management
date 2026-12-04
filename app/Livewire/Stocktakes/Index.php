<?php

namespace App\Livewire\Stocktakes;

use App\Models\Category;
use App\Models\Stocktake;
use App\Models\Warehouse;
use App\Services\StocktakeService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public ?int $warehouse_id = null;

    public ?int $category_id = null;

    public string $notes = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('stocktakes.view'), 403);
        $this->warehouse_id = Warehouse::default()->id;
    }

    public function start(StocktakeService $service)
    {
        abort_unless(auth()->user()->can('stocktakes.manage'), 403);
        $this->validate(['warehouse_id' => 'required|exists:warehouses,id', 'category_id' => 'nullable|exists:categories,id', 'notes' => 'nullable|string|max:255']);

        $take = $service->start($this->warehouse_id, auth()->user(), $this->category_id, $this->notes ?: null);

        return $this->redirectRoute('stocktakes.show', $take, navigate: true);
    }

    public function render()
    {
        return view('livewire.stocktakes.index', [
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'takes' => Stocktake::with(['warehouse', 'user'])->withCount('items')->latest()->latest('id')->paginate(10),
            'canManage' => auth()->user()->can('stocktakes.manage'),
        ]);
    }
}
