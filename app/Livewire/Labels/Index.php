<?php

namespace App\Livewire\Labels;

use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    #[Url]
    public string $ids = '';

    public string $search = '';

    public int $copies = 1;

    public bool $showPrice = true;

    /** @var array<int, int> */
    public array $selected = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('catalog.view'), 403);

        $this->selected = collect(explode(',', $this->ids))->filter()->map('intval')->all();
    }

    public function toggle(int $id): void
    {
        $this->selected = in_array($id, $this->selected, true)
            ? array_values(array_diff($this->selected, [$id]))
            : [...$this->selected, $id];
    }

    public function render()
    {
        return view('livewire.labels.index', [
            'candidates' => Product::search($this->search)->orderBy('name')->take(12)->get(),
            'labels' => Product::whereIn('id', $this->selected)->orderBy('name')->get(),
            'copies' => max(1, min(100, $this->copies)),
        ]);
    }
}
