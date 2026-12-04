<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $newRole = 'storekeeper';

    public function setRole(User $user, string $role): void
    {
        abort_unless(in_array($role, Permissions::ROLES, true), 422);

        if ($user->id === auth()->id() && $role !== 'admin') {
            session()->flash('error', __('You cannot remove your own admin role.'));

            return;
        }

        $user->update(['role' => $role]);
        session()->flash('status', __('Role updated for :name.', ['name' => $user->name]));
    }

    public function addUser(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'newRole' => 'required|in:'.implode(',', Permissions::ROLES),
        ]);

        User::create([
            'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'role' => $data['newRole'],
        ])->forceFill(['email_verified_at' => now()])->save();

        $this->reset(['name', 'email', 'password']);
        session()->flash('status', __('User created.'));
    }

    public function delete(User $user): void
    {
        if ($user->id === auth()->id()) {
            session()->flash('error', __('You cannot delete your own account.'));

            return;
        }

        $user->delete();
        session()->flash('status', __('User deleted.'));
    }

    public function render()
    {
        return view('livewire.users.index', [
            'users' => User::orderBy('name')->paginate(15),
            'roles' => Permissions::ROLES,
        ]);
    }
}
