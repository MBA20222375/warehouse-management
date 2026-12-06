<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, LogsActivity, Notifiable;

    /**
     * Role and is_active are deliberately not mass-assignable: they decide what a
     * user may do, so they are only ever set with forceFill() from admin code.
     * A new account gets the least privileged role unless something says otherwise.
     */
    protected $attributes = [
        'role' => 'viewer',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function hasPermission(string $permission): bool
    {
        return Permissions::roleHas($this->role, $permission);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Users who should receive stock alerts. */
    public static function alertRecipients()
    {
        return static::whereIn('role', ['admin', 'manager'])->get();
    }
}
