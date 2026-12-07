<?php

namespace App\Livewire\Users;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\Permissions;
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

    public bool $isActive = true;

    public ?int $editingId = null;

    public bool $showForm = false;

    public string $search = '';

    public string $role = 'admin';

    public bool $filterByRole = false;

    /** @var array<string, array<string, bool>> role => permission => allowed (editable roles only) */
    public array $matrix = [];

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('users.manage'), 403);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('users.manage'), 403);
        $this->loadMatrix();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    private function loadMatrix(): void
    {
        foreach (Permissions::ROLES as $r) {
            $has = Permissions::forRole($r);
            foreach (Permissions::ALL as $p) {
                $this->matrix[$r][str_replace('.', '_', $p)] = in_array('*', $has, true) || in_array($p, $has, true);
            }
        }
    }

    public function selectRole(string $role): void
    {
        abort_unless(in_array($role, Permissions::ROLES, true), 422);
        $this->filterByRole = $this->role === $role ? ! $this->filterByRole : true;
        $this->role = $role;
        $this->resetPage();
    }

    public function savePermissions(): void
    {
        $custom = [];
        foreach (Permissions::ROLES as $r) {
            if ($r === 'admin') {
                continue;
            }
            $custom[$r] = array_values(array_filter(Permissions::ALL, fn ($p) => ! empty($this->matrix[$r][str_replace('.', '_', $p)])));
        }
        Setting::put('role_permissions', $custom);
        ActivityLog::record('updated', null, __('Role permissions updated'));
        session()->flash('status', __('Permissions saved.'));
    }

    public function resetPermissions(): void
    {
        Setting::put('role_permissions', []);
        $this->loadMatrix();
        ActivityLog::record('updated', null, __('Role permissions reset to defaults'));
        session()->flash('status', __('Permissions reset to the defaults.'));
    }

    public function setRole(User $user, string $role): void
    {
        abort_unless(in_array($role, Permissions::ROLES, true), 422);

        if ($user->id === auth()->id() && $role !== 'admin') {
            session()->flash('error', __('You cannot remove your own admin role.'));

            return;
        }

        // role is not mass-assignable, so it is set explicitly here.
        $user->forceFill(['role' => $role])->save();
        session()->flash('status', __('Role updated for :name.', ['name' => $user->name]));
    }

    public function create(): void
    {
        $this->resetErrorBag();
        $this->reset(['name', 'email', 'password', 'editingId']);
        $this->newRole = $this->filterByRole ? $this->role : 'storekeeper';
        $this->isActive = true;
        $this->showForm = true;
    }

    public function edit(User $user): void
    {
        $this->resetErrorBag();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->newRole = $user->role;
        $this->isActive = (bool) $user->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        if ($this->editingId) {
            $data = $this->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email,'.$this->editingId,
                'password' => 'nullable|string|min:8',
                'newRole' => 'required|in:'.implode(',', Permissions::ROLES),
            ]);
            $user = User::findOrFail($this->editingId);

            if ($user->id === auth()->id() && ($data['newRole'] !== 'admin' || ! $this->isActive)) {
                session()->flash('error', __('You cannot remove your own admin role.'));
                $this->showForm = false;

                return;
            }

            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            $user->forceFill(['role' => $data['newRole'], 'is_active' => $this->isActive]);
            if ($data['password']) {
                $user->password = $data['password'];
            }
            $user->save();
            $this->showForm = false;
            session()->flash('status', __('User updated.'));

            return;
        }

        $this->addUser();
        $this->showForm = false;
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
            'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
        ])->forceFill(['role' => $data['newRole'], 'email_verified_at' => now()])->save();

        $this->reset(['name', 'email', 'password']);
        session()->flash('status', __('User created.'));
    }

    public function toggleActive(User $user): void
    {
        if ($user->id === auth()->id()) {
            session()->flash('error', __('You cannot disable your own account.'));

            return;
        }
        $user->forceFill(['is_active' => ! $user->is_active])->save();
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

    public function export()
    {
        $rows = User::orderBy('name')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Role', 'Active', 'Last login']);
            foreach ($rows as $u) {
                fputcsv($out, [$u->name, $u->email, $u->role, $u->is_active ? 'yes' : 'no', $u->last_login_at?->format('Y-m-d H:i')]);
            }
            fclose($out);
        }, 'users-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function render()
    {
        $counts = User::selectRaw('role, count(*) as c')->groupBy('role')->pluck('c', 'role');

        return view('livewire.users.index', [
            'users' => User::query()
                ->when($this->filterByRole, fn ($q) => $q->where('role', $this->role))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")))
                ->orderBy('name')->paginate(10),
            'roles' => Permissions::ROLES,
            'counts' => $counts,
            'total' => User::count(),
            'groups' => Permissions::GROUPS,
        ]);
    }
}
