<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function hasRole(RoleName|string ...$roles): bool
    {
        $slugs = array_map(fn ($role) => $role instanceof RoleName ? $role->value : $role, $roles);

        return $this->roles->whereIn('slug', $slugs)->isNotEmpty();
    }

    public function isOwner(): bool
    {
        return $this->hasRole(RoleName::Owner);
    }

    /** @param list<string> $slugs */
    public function syncRoles(array $slugs): void
    {
        $this->roles()->sync(Role::whereIn('slug', $slugs)->pluck('id'));
        $this->unsetRelation('roles');
    }
}
