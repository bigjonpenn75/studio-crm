<?php

namespace App\Enums;

enum BookingType: string
{
    case Consultation = 'consultation';
    case Session = 'session';
    case Blocked = 'blocked'; // artist's own blocked time, no client

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
