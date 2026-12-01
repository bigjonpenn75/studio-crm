<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';          // studio owner / manager: everything, including users and settings
    case FrontDesk = 'front_desk'; // diaries, clients, payments; no users or settings
    case Artist = 'artist';        // artist app only: their own diary and clients

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Studio admin',
            self::FrontDesk => 'Front desk',
            self::Artist => 'Artist',
        };
    }

    public function canUseCrm(): bool
    {
        return $this !== self::Artist;
    }
}
