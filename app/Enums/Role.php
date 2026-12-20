<?php

namespace App\Enums;

enum Role: string
{
    case Requester = 'requester';
    case Agent = 'agent';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Requester => 'Pelapor',
            self::Agent => 'Teknisi',
            self::Admin => 'Admin IT',
        };
    }

    /** Teknisi dan admin sama-sama "staf" yang menangani tiket. */
    public function isStaff(): bool
    {
        return $this !== self::Requester;
    }
}
