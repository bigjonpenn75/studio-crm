<?php

namespace Tests\Feature;

use App\Enums\AbsenceStatus;
use App\Enums\AbsenceType;
use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailable;
use App\Models\Artist;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Setting;
use App\Services\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    private Availability $availability;

    private Artist $artist;

    private CarbonImmutable $tuesday;

    protected function setUp(): void
    {
        parent::setUp();
        // "Now" is Monday 4 January 2027, 09:00. The artist works Tue–Sat 10:00–18:00.
        CarbonImmutable::setTestNow('2027-01-04 09:00:00');
        Carbon::setTestNow('2027-01-04 09:00:00');
        $this->availability = app(Availability::class);
        $this->artist = Artist::factory()->working()->create();
        $this->tuesday = CarbonImmutable::parse('2027-01-12'); // well outside the notice period
    }

    private function times(CarbonImmutable $date, ?int $minutes = null): array
    {
        return array_map(fn ($s) => $s->format('H:i'), $this->availability->slots($this->artist, $date, $minutes));
    }

    private function book(string $start, string $end, BookingStatus $status = BookingStatus::Confirmed, array $extra = []): Booking
    {
        return Booking::create(['artist_id' => $this->artist->id, 'status' => $status, 'starts_at' => $start, 'ends_at' => $end, ...$extra]);
    }

    public function test_slots_follow_the_weekly_working_hours(): void
    {
        $slots = $this->times($this->tuesday);
        $this->assertSame('10:00', $slots[0]);
        $this->assertSame('17:30', end($slots)); // a 30-minute consultation must finish by 18:00
        $this->assertCount(16, $slots);

        $this->assertSame([], $this->times(CarbonImmutable::parse('2027-01-11')), 'Monday is not a working day');
    }

    public function test_a_longer_appointment_must_still_fit_inside_the_day(): void
    {
        $slots = $this->times($this->tuesday, 120);
        $this->assertSame('16:00', end($slots));
    }

    public function test_bookings_remove_the_slots_they_overlap(): void
    {
        $this->book('2027-01-12 11:00', '2027-01-12 12:00');
        $slots = $this->times($this->tuesday);

        $this->assertContains('10:30', $slots);
        $this->assertNotContains('11:00', $slots);
        $this->assertNotContains('11:30', $slots);
        $this->assertContains('12:00', $slots);
    }

    public function test_cancelled_and_expired_bookings_free_the_slot(): void
    {
        $this->book('2027-01-12 11:00', '2027-01-12 12:00', BookingStatus::Cancelled);
        $this->book('2027-01-12 13:00', '2027-01-12 14:00', BookingStatus::Expired);
        $this->book('2027-01-12 15:00', '2027-01-12 16:00', BookingStatus::Held, ['hold_expires_at' => now()->subMinute()]);

        $this->assertCount(16, $this->times($this->tuesday));
    }

    public function test_a_live_hold_blocks_the_slot_until_it_runs_out(): void
    {
        $hold = $this->availability->hold($this->artist, $this->tuesday->setTime(14, 0));
        $this->assertSame(BookingStatus::Held, $hold->status);
        $this->assertSame(5000, $hold->deposit_pence);
        $this->assertNotContains('14:00', $this->times($this->tuesday));

        $this->travel(11)->minutes(); // default hold is 10 minutes
        $this->assertContains('14:00', $this->times($this->tuesday));
        $this->assertSame(1, $this->availability->expireHolds());
        $this->assertSame(BookingStatus::Expired, $hold->fresh()->status);
    }

    public function test_the_same_slot_cannot_be_held_twice(): void
    {
        $this->availability->hold($this->artist, $this->tuesday->setTime(14, 0));

        $this->expectException(SlotUnavailable::class);
        $this->availability->hold($this->artist, $this->tuesday->setTime(14, 0));
    }

    public function test_a_hold_is_refused_outside_working_hours(): void
    {
        $this->expectException(SlotUnavailable::class);
        $this->availability->hold($this->artist, $this->tuesday->setTime(17, 45)); // would finish at 18:15
    }

    public function test_one_artists_bookings_do_not_affect_another(): void
    {
        $other = Artist::factory()->working()->create();
        $this->availability->hold($this->artist, $this->tuesday->setTime(14, 0));

        $this->assertInstanceOf(Booking::class, $this->availability->hold($other, $this->tuesday->setTime(14, 0)));
    }

    public function test_buffer_keeps_a_gap_either_side_of_a_booking(): void
    {
        $this->artist->update(['buffer_minutes' => 30]);
        $this->book('2027-01-12 12:00', '2027-01-12 13:00');
        $slots = $this->times($this->tuesday);

        $this->assertContains('11:00', $slots);   // ends 11:30, the buffer starts then
        $this->assertNotContains('11:30', $slots);
        $this->assertNotContains('13:00', $slots);
        $this->assertContains('13:30', $slots);
    }

    public function test_minimum_notice_and_booking_horizon(): void
    {
        // 24 hours' notice from Monday 09:00: Tuesday 5 Jan opens at 10:00, which is fine.
        $this->assertSame('10:00', $this->times(CarbonImmutable::parse('2027-01-05'))[0]);

        Setting::put('min_notice_hours', 28); // → not before Tuesday 13:00
        $this->assertSame('13:00', $this->times(CarbonImmutable::parse('2027-01-05'))[0]);

        Setting::put('max_advance_days', 14);
        $this->assertNotEmpty($this->times(CarbonImmutable::parse('2027-01-16')));
        $this->assertSame([], $this->times(CarbonImmutable::parse('2027-01-19')));
    }

    public function test_studio_closures_and_approved_absence_remove_the_day(): void
    {
        Closure::create(['starts_on' => '2027-01-12', 'ends_on' => '2027-01-12', 'reason' => 'Refit']);
        $this->assertSame([], $this->times($this->tuesday));

        $wednesday = $this->tuesday->addDay();
        $absence = $this->artist->absences()->create(['type' => AbsenceType::Holiday, 'status' => AbsenceStatus::Requested, 'starts_on' => '2027-01-13', 'ends_on' => '2027-01-15']);
        $this->assertNotEmpty($this->times($wednesday), 'a request that is not yet approved does not block the diary');

        $absence->update(['status' => AbsenceStatus::Approved]);
        $this->assertSame([], $this->times($wednesday));
        $this->assertNotEmpty($this->times($this->tuesday->addDays(4)), 'Saturday is after the holiday');
    }

    public function test_one_off_overrides_replace_the_weekly_pattern_for_that_date(): void
    {
        // Short day on a normal working day.
        $this->artist->overrides()->create(['date' => '2027-01-12', 'start_time' => '12:00', 'end_time' => '14:00']);
        $this->assertSame(['12:00', '12:30', '13:00', '13:30'], $this->times($this->tuesday));

        // A day off.
        $this->artist->overrides()->create(['date' => '2027-01-13']);
        $this->assertSame([], $this->times($this->tuesday->addDay()));

        // An extra day on a normal day off.
        $this->artist->overrides()->create(['date' => '2027-01-11', 'start_time' => '10:00', 'end_time' => '11:00']);
        $this->assertSame(['10:00', '10:30'], $this->times(CarbonImmutable::parse('2027-01-11')));
    }

    public function test_artist_and_studio_defaults_for_length_and_deposit(): void
    {
        $this->assertSame(30, $this->artist->consultationMinutes());
        $this->assertSame(5000, $this->artist->depositPence());

        Setting::put('deposit_pence', 4000);
        $this->assertSame(4000, $this->artist->depositPence());

        $this->artist->update(['deposit_pence' => 10000, 'consultation_minutes' => 60]);
        $this->assertSame(10000, $this->artist->depositPence());
        $this->assertSame('17:00', collect($this->times($this->tuesday))->last());
    }
}
