<?php

namespace App\Livewire\Notifications;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $filter = 'all'; // all, unread, low_stock, expiry

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function markRead(string $id): void
    {
        auth()->user()->notifications()->whereKey($id)->first()?->markAsRead();
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function delete(string $id): void
    {
        auth()->user()->notifications()->whereKey($id)->delete();
    }

    public function clearRead(): void
    {
        auth()->user()->readNotifications()->delete();
    }

    public function render()
    {
        $user = auth()->user();
        $query = $user->notifications()
            ->when($this->filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when(in_array($this->filter, ['low_stock', 'expiry'], true), fn ($q) => $q->where('data', 'like', '%"type":"'.$this->filter.'"%'))
            ->latest();

        return view('livewire.notifications.index', [
            'items' => $query->paginate(10),
            'unread' => $user->unreadNotifications()->count(),
            'total' => $user->notifications()->count(),
            'lowStock' => $user->notifications()->where('data', 'like', '%"type":"low_stock"%')->count(),
            'expiry' => $user->notifications()->where('data', 'like', '%"type":"expiry"%')->count(),
        ]);
    }
}
