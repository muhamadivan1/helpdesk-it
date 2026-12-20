<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\TicketStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property Role $role
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'department', 'phone', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isAgent(): bool
    {
        return $this->role === Role::Agent;
    }

    /** Teknisi atau admin. */
    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function requestedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'requester_id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assignee_id');
    }

    /** Staf aktif yang bisa menerima penugasan tiket. */
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereIn('role', [Role::Agent->value, Role::Admin->value]);
    }

    /** Jumlah tiket aktif yang sedang dipegang (beban kerja). */
    public function activeTicketCount(): int
    {
        return $this->assignedTickets()->whereIn('status', TicketStatus::activeValues())->count();
    }
}
