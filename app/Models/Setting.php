<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Studio-wide booking rules, editable under Settings. Artists can override the
 * first three on their own profile.
 */
class Setting extends Model
{
    public const DEFAULTS = [
        'consultation_minutes' => 30,   // length of a consultation
        'deposit_pence' => 5000,        // consultation deposit
        'buffer_minutes' => 0,          // gap kept clear either side of a booking
        'slot_interval_minutes' => 30,  // how often start times are offered
        'min_notice_hours' => 24,       // earliest a client can book from now
        'max_advance_days' => 90,       // how far ahead clients can book
        'hold_minutes' => 10,           // how long a slot is held while the client pays
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    private static ?array $loaded = null;

    public static function int(string $key): int
    {
        self::$loaded ??= self::query()->pluck('value', 'key')->all();

        return (int) (self::$loaded[$key] ?? self::DEFAULTS[$key]);
    }

    public static function put(string $key, int|string|null $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        self::$loaded = null;
    }

    public static function flush(): void
    {
        self::$loaded = null;
    }
}
