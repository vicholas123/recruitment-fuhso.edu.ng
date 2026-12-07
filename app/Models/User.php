<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'permissions', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public const AREAS = [
        'vacancies' => 'Vacancies',
        'applications' => 'Applications and invitations',
        'exams' => 'CBT tests and results',
        'departments' => 'Departments',
    ];

    public const ACTIONS = ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete'];

    /**
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return collect(self::AREAS)->keys()->crossJoin(array_keys(self::ACTIONS))->map(fn ($pair) => implode('.', $pair))->all();
    }

    /**
     * @return list<string>
     */
    public static function defaultPermissions(): array
    {
        return array_map(fn ($area) => "{$area}.view", array_keys(self::AREAS));
    }

    public function hasPermission(string $permission): bool
    {
        return $this->isSuperAdmin() || in_array($permission, $this->permissions ?? [], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }
}
