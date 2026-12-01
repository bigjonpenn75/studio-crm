<?php

namespace App\Enums;

enum AbsenceType: string
{
    case Holiday = 'holiday';
    case Sickness = 'sickness';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
