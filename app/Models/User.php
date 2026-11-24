<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'username', 'phone', 'password', 'role', 'must_change_password'];

    protected $hidden = ['password', 'remember_token', 'api_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'must_change_password' => 'boolean'];
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
