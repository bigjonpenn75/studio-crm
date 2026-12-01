<?php

namespace App\Models;

use Database\Factories\ArtistFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Artist extends Model
{
    /** @use HasFactory<ArtistFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['styles' => 'array', 'bookable' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Artist $artist) {
            $artist->slug = $artist->slug ?: self::uniqueSlug($artist->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'artist';
        $slug = $base;
        for ($i = 2; self::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // ---- Effective booking rules: the artist's own value, else the studio default ----

    public function consultationMinutes(): int
    {
        return $this->consultation_minutes ?? Setting::int('consultation_minutes');
    }

    public function depositPence(): int
    {
        return $this->deposit_pence ?? Setting::int('deposit_pence');
    }

    public function bufferMinutes(): int
    {
        return $this->buffer_minutes ?? Setting::int('buffer_minutes');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->orderBy('weekday')->orderBy('start_time');
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(AvailabilityOverride::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeBookable(Builder $q): Builder
    {
        return $q->where('bookable', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }
}
