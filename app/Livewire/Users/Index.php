<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function setRole(User $user, string $role): void
    {
        abort_unless(in_array($role, ['admin', 'staff'], true), 422);

        if ($user->id === auth()->id() && $role !== 'admin') {
            session()->flash('error', 'You cannot remove your own admin role.');

            return;
        }

        $user->update(['role' => $role]);
        session()->flash('status', 'Role updated for '.$user->name.'.');
    }

    public function render()
    {
        return view('livewire.users.index', [
            'users' => User::orderBy('name')->paginate(15),
        ]);
    }
}
