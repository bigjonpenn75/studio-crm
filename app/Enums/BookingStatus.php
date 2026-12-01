<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Held = 'held';           // slot reserved while the client completes the form / pays
    case Confirmed = 'confirmed'; // deposit cleared (or booked by staff)
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
    case Expired = 'expired';     // hold ran out without payment

    public function label(): string
    {
        return match ($this) {
            self::NoShow => 'No-show',
            default => ucfirst($this->value),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Held => 'amber',
            self::Confirmed => 'green',
            self::Completed => 'blue',
            self::NoShow => 'red',
            self::Cancelled, self::Expired => 'slate',
        };
    }

    /** Statuses that take up the artist's time (a hold only while it is unexpired). */
    public static function occupying(): array
    {
        return [self::Confirmed, self::Completed, self::NoShow];
    }
}
