<?php

namespace App\Enums;

enum AbsenceStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Declined = 'declined';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
