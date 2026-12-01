<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A run of days the whole studio is shut. */
class Closure extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}
