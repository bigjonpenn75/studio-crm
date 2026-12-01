<?php

namespace App\Livewire\Portal;

use App\Models\Booking;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class MyDiary extends Component
{
    public function render()
    {
        $artist = auth()->user()->artist;

        return view('livewire.portal.my-diary', [
            'artist' => $artist,
            // Only ever this artist's own bookings.
            'days' => Booking::with('client')->where('artist_id', $artist->id)->occupying()
                ->where('ends_at', '>=', today())->orderBy('starts_at')->limit(200)->get()
                ->groupBy(fn (Booking $b) => $b->starts_at->toDateString()),
        ])->title('My diary');
    }
}
