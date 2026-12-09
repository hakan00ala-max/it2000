<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffUser extends Authenticatable
{
    protected $table = 'staff_users';
    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected $casts = [
        'password' => 'hashed',
        'two_factor_secret' => 'encrypted',
        'two_factor_confirmed_at' => 'datetime',
        'last_login_at' => 'datetime',
        'must_change_password' => 'boolean',
    ];

    public function role(): BelongsTo { return $this->belongsTo(Role::class); }

    public function can($abilities, $arguments = []): bool
    {
        if (! is_string($abilities) || ! $this->role) {
            return false;
        }
        // the admin role always holds every permission (RoleController refuses to edit it), so a permission added
        // by a migration that has not run on a server yet must not hide a feature from the admin
        return $this->role->code === 'admin' || $this->role->permissions->contains('code', $abilities);
    }

    public function isActive(): bool { return $this->status === 'active'; }

    /**
     * Changes whenever the password or the 2FA secret changes. Kept in the session at sign-in;
     * EnsureStaff signs out every other session that holds an old value (password reset by an admin,
     * 2FA reset, password changed after a leak).
     */
    public function sessionFingerprint(): string
    {
        return hash_hmac('sha256', $this->getRawOriginal('password').'|'.$this->getRawOriginal('two_factor_secret'), (string) config('app.key'));
    }
}
