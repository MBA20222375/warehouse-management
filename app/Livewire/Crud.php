<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Base class for the simple "form on top, table below" master-data pages.
 * Subclasses only describe the model, fields and columns.
 */
#[Layout('layouts.app')]
abstract class Crud extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public array $form = [];

    public string $search = '';

    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    abstract protected function title(): string;

    /** Permission prefix, e.g. "catalog" => catalog.view / catalog.manage. */
    abstract protected function permission(): string;

    /** @return array<string, array{label: string, type?: string, rules: string, default?: mixed, options?: array}> */
    abstract protected function fields(): array;

    /** @return array<int, array{0: string, 1: string|\Closure}> */
    abstract protected function columns(): array;

    protected function with(): array
    {
        return [];
    }

    /** @return array<int, array{0: string, 1: mixed, 2?: string|null, 3?: string, 4?: string}> */
    protected function kpis(): array
    {
        return [];
    }

    protected function searchColumns(): array
    {
        return ['name'];
    }

    protected function orderBy(): string
    {
        return 'name';
    }

    /** Return a message to block deletion, or null to allow it. */
    protected function deleteBlockedReason(Model $model): ?string
    {
        return null;
    }

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can($this->permission().'.view'), 403);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can($this->permission().'.view'), 403);
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->form = collect($this->fields())->map(fn ($f) => $f['default'] ?? '')->all();
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return collect($this->fields())->mapWithKeys(fn ($f, $key) => [
            "form.$key" => str_replace('{id}', (string) ($this->editingId ?? 'NULL'), $f['rules']),
        ])->all();
    }

    protected function validationAttributes(): array
    {
        return collect($this->fields())->mapWithKeys(fn ($f, $key) => ["form.$key" => mb_strtolower($f['label'])])->all();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can($this->permission().'.manage'), 403);

        $data = $this->validate()['form'];
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);

        $class = $this->modelClass();
        $class::updateOrCreate(['id' => $this->editingId], $data);

        $this->resetForm();
        session()->flash('status', __('Saved.'));
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()->can($this->permission().'.manage'), 403);

        $model = ($this->modelClass())::findOrFail($id);
        $this->editingId = $id;
        $this->form = collect($this->fields())->map(fn ($f, $key) => $model->{$key} ?? '')->all();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can($this->permission().'.manage'), 403);

        $model = ($this->modelClass())::findOrFail($id);

        if ($reason = $this->deleteBlockedReason($model)) {
            session()->flash('error', $reason);

            return;
        }

        $model->delete();
        session()->flash('status', __('Deleted.'));
    }

    public function render()
    {
        $class = $this->modelClass();

        $rows = $class::query()
            ->when($this->with()['with'] ?? null, fn ($q, $with) => $q->with($with))
            ->when($this->with()['withCount'] ?? null, fn ($q, $with) => $q->withCount($with))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    foreach ($this->searchColumns() as $col) {
                        $q->orWhere($col, 'like', '%'.$this->search.'%');
                    }
                });
            })
            ->orderBy($this->orderBy())
            ->paginate(10);

        return view('livewire.crud', [
            'rows' => $rows,
            'title' => $this->title(),
            'fields' => $this->fields(),
            'columns' => $this->columns(),
            'canManage' => auth()->user()->can($this->permission().'.manage'),
            'kpis' => $this->kpis(),
        ]);
    }
}
