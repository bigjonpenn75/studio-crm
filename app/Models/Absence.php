<?php

namespace App\Models;

use App\Enums\AbsenceStatus;
use App\Enums\AbsenceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['type' => AbsenceType::class, 'status' => AbsenceStatus::class, 'starts_on' => 'date', 'ends_on' => 'date', 'decided_at' => 'datetime'];
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }
}
