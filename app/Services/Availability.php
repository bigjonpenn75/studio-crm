<?php

namespace App\Services;

use App\Enums\AbsenceStatus;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Exceptions\SlotUnavailable;
use App\Models\Absence;
use App\Models\Artist;
use App\Models\AvailabilityOverride;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The single source of truth for "when is this artist free?".
 *
 *   working time  = one-off overrides for the date, else the weekly pattern
 *                   (nothing on studio closures or approved absence)
 *   free time     = working time − bookings − live holds, each padded by the buffer
 *
 * The public form, the diary and staff bookings all go through here, and hold()
 * re-checks under a row lock so two people cannot take the same slot.
 */
class Availability
{
    /**
     * The periods an artist is at work on a date.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function workingWindows(Artist $artist, CarbonImmutable $date): array
    {
        $day = $date->toDateString();

        if (Closure::whereDate('starts_on', '<=', $day)->whereDate('ends_on', '>=', $day)->exists()) {
            return [];
        }
        if (Absence::where('artist_id', $artist->id)->where('status', AbsenceStatus::Approved)
            ->whereDate('starts_on', '<=', $day)->whereDate('ends_on', '>=', $day)->exists()) {
            return [];
        }

        $overrides = AvailabilityOverride::where('artist_id', $artist->id)->whereDate('date', $day)->orderBy('start_time')->get();
        $rows = $overrides->isNotEmpty()
            ? $overrides->filter(fn ($o) => $o->start_time && $o->end_time)
            : $artist->workingHours()->where('weekday', $date->dayOfWeekIso)->get();

        return $rows
            ->map(fn ($r) => [$date->setTimeFromTimeString($r->start_time), $date->setTimeFromTimeString($r->end_time)])
            ->filter(fn ($w) => $w[1]->gt($w[0]))
            ->values()->all();
    }

    /**
     * Bookable start times for a date, as the public form offers them.
     *
     * @return list<CarbonImmutable>
     */
    public function slots(Artist $artist, CarbonImmutable $date, ?int $minutes = null, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $date = $date->startOfDay();
        $minutes ??= $artist->consultationMinutes();
        $earliest = $now->addHours(Setting::int('min_notice_hours'));
        $lastDay = $now->startOfDay()->addDays(Setting::int('max_advance_days'));

        if ($date->gt($lastDay) || $date->endOfDay()->lt($earliest)) {
            return [];
        }

        $windows = $this->workingWindows($artist, $date);
        if (! $windows) {
            return [];
        }

        $busy = $this->busy($artist, $date, $date->addDay());
        $step = max(5, Setting::int('slot_interval_minutes'));
        $slots = [];

        foreach ($windows as [$open, $close]) {
            for ($start = $open; $start->addMinutes($minutes)->lte($close); $start = $start->addMinutes($step)) {
                if ($start->gte($earliest) && ! $this->clashes($busy, $start, $start->addMinutes($minutes))) {
                    $slots[] = $start;
                }
            }
        }

        return $slots;
    }

    /** Can this exact time be booked? Staff may pass $enforceRules = false to book inside the notice period. */
    public function isFree(Artist $artist, CarbonImmutable $start, int $minutes, ?int $ignoreBookingId = null, bool $enforceRules = true, ?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now();
        $end = $start->addMinutes($minutes);

        if ($enforceRules) {
            if ($start->lt($now->addHours(Setting::int('min_notice_hours')))
                || $start->startOfDay()->gt($now->startOfDay()->addDays(Setting::int('max_advance_days')))) {
                return false;
            }
        }

        $inside = false;
        foreach ($this->workingWindows($artist, $start->startOfDay()) as [$open, $close]) {
            $inside = $inside || ($start->gte($open) && $end->lte($close));
        }
        if (! $inside) {
            return false;
        }

        return ! $this->clashes($this->busy($artist, $start->startOfDay(), $end->endOfDay(), $ignoreBookingId), $start, $end);
    }

    /**
     * Reserve a slot for a client who is part-way through the booking form.
     * The hold lapses by itself after `hold_minutes` unless the deposit clears.
     *
     * @throws SlotUnavailable
     */
    public function hold(Artist $artist, CarbonImmutable $start, ?int $minutes = null, array $attributes = []): Booking
    {
        $minutes ??= $artist->consultationMinutes();

        return DB::transaction(function () use ($artist, $start, $minutes, $attributes) {
            // Serialise bookings per artist: concurrent requests queue on this row.
            Artist::whereKey($artist->id)->lockForUpdate()->first();

            if (! $this->isFree($artist, $start, $minutes)) {
                throw new SlotUnavailable;
            }

            return Booking::create([
                'type' => BookingType::Consultation,
                'deposit_pence' => $artist->depositPence(),
                ...$attributes,
                'artist_id' => $artist->id,
                'status' => BookingStatus::Held,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes($minutes),
                'hold_expires_at' => CarbonImmutable::now()->addMinutes(Setting::int('hold_minutes')),
            ]);
        });
    }

    /** Mark lapsed holds as expired (they already stopped blocking the diary when they ran out). */
    public function expireHolds(): int
    {
        return Booking::where('status', BookingStatus::Held)->where('hold_expires_at', '<=', now())
            ->update(['status' => BookingStatus::Expired]);
    }

    /**
     * Occupied periods in [from, to), padded by the artist's buffer.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function busy(Artist $artist, CarbonImmutable $from, CarbonImmutable $to, ?int $ignoreBookingId = null): array
    {
        $buffer = $artist->bufferMinutes();

        return Booking::where('artist_id', $artist->id)->occupying()
            ->overlapping($from->subMinutes($buffer), $to->addMinutes($buffer))
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->get(['starts_at', 'ends_at'])
            ->map(fn (Booking $b) => [$b->starts_at->subMinutes($buffer), $b->ends_at->addMinutes($buffer)])
            ->all();
    }

    private function clashes(array $busy, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($busy as [$from, $to]) {
            if ($start->lt($to) && $end->gt($from)) {
                return true;
            }
        }

        return false;
    }
}
