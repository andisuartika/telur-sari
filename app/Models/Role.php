<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $guarded = [];

    protected $casts = ['is_owner' => 'boolean', 'permissions' => 'array'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function allows(string $permission): bool
    {
        return $this->is_owner || in_array($permission, $this->permissions ?? [], true);
    }

    /** Peran pemilik tidak boleh diubah atau dihapus supaya tidak ada yang terkunci dari sistem. */
    public function isLocked(): bool
    {
        return $this->is_owner;
    }
}
