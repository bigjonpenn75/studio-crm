<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => BookingType::class,
            'status' => BookingStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'hold_expires_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            $booking->reference = $booking->reference ?: self::newReference();
        });
    }

    /** Short, unambiguous reference for clients to quote (no 0/O, 1/I). */
    public static function newReference(): string
    {
        do {
            $ref = '';
            for ($i = 0; $i < 8; $i++) {
                $ref .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
            }
        } while (self::where('reference', $ref)->exists());

        return $ref;
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class)->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /** Bookings that take up the artist's time: firm ones, plus holds that have not run out. */
    public function scopeOccupying(Builder $q): Builder
    {
        return $q->where(fn (Builder $w) => $w
            ->whereIn('status', BookingStatus::occupying())
            ->orWhere(fn (Builder $h) => $h->where('status', BookingStatus::Held)->where('hold_expires_at', '>', now())));
    }

    /** Overlapping the half-open interval [from, to). */
    public function scopeOverlapping(Builder $q, \DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return $q->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    public function isLiveHold(): bool
    {
        return $this->status === BookingStatus::Held && $this->hold_expires_at?->isFuture();
    }
}
