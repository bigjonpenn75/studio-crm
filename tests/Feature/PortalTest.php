<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Artist;
use App\Models\Booking;
use App\Models\Client;
use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_an_artist_sees_only_their_own_bookings(): void
    {
        $me = $this->artistUser();
        $other = Artist::factory()->create();
        $mine = Client::factory()->create(['first_name' => 'Mia', 'last_name' => 'Mine']);
        $theirs = Client::factory()->create(['first_name' => 'Theo', 'last_name' => 'Theirs']);
        $when = ['starts_at' => now()->addDays(3)->setTime(12, 0), 'ends_at' => now()->addDays(3)->setTime(12, 30), 'status' => BookingStatus::Confirmed];

        Booking::create([...$when, 'artist_id' => $me->artist->id, 'client_id' => $mine->id]);
        Booking::create([...$when, 'artist_id' => $other->id, 'client_id' => $theirs->id]);

        $this->actingAs($me)->get('/portal')->assertOk()->assertSee('Mia Mine')->assertDontSee('Theo Theirs');
    }
}
