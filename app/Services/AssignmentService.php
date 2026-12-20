<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\User;

/**
 * Penugasan otomatis tiket baru:
 *  1. teknisi default kategori (bila diatur dan masih aktif), kalau tidak
 *  2. teknisi aktif dengan jumlah tiket aktif paling sedikit (load balancing);
 *     bila sama, yang paling lama tidak menerima tiket (round-robin).
 */
class AssignmentService
{
    public function pickAgent(Category $category): ?User
    {
        $default = $category->defaultAgent;
        if ($default && $default->is_active && $default->isStaff()) {
            return $default;
        }

        return User::query()
            ->where('role', Role::Agent->value)
            ->where('is_active', true)
            ->withCount(['assignedTickets as active_tickets' => fn ($q) => $q->whereIn('status', TicketStatus::activeValues())])
            ->withMax('assignedTickets as last_assigned_at', 'created_at')
            ->orderBy('active_tickets')
            ->orderByRaw('last_assigned_at IS NOT NULL, last_assigned_at') // belum pernah dapat tiket = paling depan
            ->orderBy('id')
            ->first();
    }
}
