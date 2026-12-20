<?php

namespace App\Enums;

/**
 * Siklus hidup tiket sebagai state machine.
 *
 *   OPEN ─► IN_PROGRESS ◄─► WAITING_USER
 *     │          │                │
 *     │          └──► RESOLVED ◄──┘
 *     │                 │  ▲
 *     │        (tutup)  ▼  │ (buka ulang)
 *     ▼              CLOSED
 *  CANCELLED
 */
enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case WaitingUser = 'waiting_user';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Baru',
            self::InProgress => 'Dikerjakan',
            self::WaitingUser => 'Menunggu Pelapor',
            self::Resolved => 'Selesai',
            self::Closed => 'Ditutup',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::InProgress, self::WaitingUser, self::Resolved, self::Cancelled],
            self::InProgress => [self::WaitingUser, self::Resolved],
            self::WaitingUser => [self::InProgress, self::Resolved],
            self::Resolved => [self::Closed, self::InProgress],
            self::Closed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Status yang masih membutuhkan tindakan teknisi. */
    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::InProgress, self::WaitingUser], true);
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [self::Open->value, self::InProgress->value, self::WaitingUser->value];
    }

    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
