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
        return is_string($abilities) ? $this->role->permissions->contains('code', $abilities) : false;
    }

    public function isActive(): bool { return $this->status === 'active'; }
}
