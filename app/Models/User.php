<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array($this->role ?? 'admin', ['admin', 'owner'], true);
    }

    public function isOwner(): bool
    {
        return $this->isAdmin();
    }

    public function isStaff(): bool
    {
        return ($this->role ?? '') === 'staff';
    }

    public function isKasir(): bool
    {
        return ($this->role ?? '') === 'kasir';
    }

    public function isManager(): bool
    {
        return ($this->role ?? '') === 'manager';
    }

    public function canModifyData(): bool
    {
        return ! $this->isManager();
    }

    public function canCreateOrder(): bool
    {
        return ! $this->isManager() && ! $this->isStaff();
    }

    public function canEditOrder(): bool
    {
        return ! $this->isManager() && ! $this->isStaff() && ! $this->isKasir();
    }

    public function canDeleteOrder(): bool
    {
        return $this->isAdmin();
    }

    public function canManageCustomers(): bool
    {
        return ! $this->isManager() && ! $this->isKasir();
    }

    public function canManageAgents(): bool
    {
        return ! $this->isManager() && ! $this->isStaff();
    }

    public function roleLabel(): string
    {
        return match ($this->role ?? 'admin') {
            'manager' => 'Manager (Read-Only)',
            'staff' => 'Staff Operasional',
            'kasir' => 'Kasir Depot',
            'owner', 'admin' => 'Admin Utama',
            default => 'Admin Utama',
        };
    }
}
