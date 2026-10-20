<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class User extends Authenticatable
{
    protected $fillable = ['email', 'password'];

    protected $hidden = ['password', 'permissions'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'permissions' => 'array'];
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions ?? [], true);
    }
}
