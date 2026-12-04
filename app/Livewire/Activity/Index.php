<?php

namespace App\Livewire\Activity;

use App\Models\ActivityLog;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $user = '';

    public string $event = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('activity.view'), 403);
    }

    public function updating($name): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.activity.index', [
            'logs' => ActivityLog::with('user')
                ->when($this->search !== '', fn ($q) => $q->where('description', 'like', "%{$this->search}%"))
                ->when($this->user !== '', fn ($q) => $q->where('user_id', $this->user))
                ->when($this->event !== '', fn ($q) => $q->where('event', $this->event))
                ->latest()->latest('id')->paginate(15),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'events' => ActivityLog::query()->distinct()->orderBy('event')->pluck('event'),
        ]);
    }
}
