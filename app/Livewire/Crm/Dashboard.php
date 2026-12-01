<?php

namespace App\Livewire\Crm;

use App\Enums\BookingStatus;
use App\Models\Artist;
use App\Models\Booking;
use App\Services\Availability;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render(Availability $availability)
    {
        $today = CarbonImmutable::today();
        $artists = Artist::ordered()->get();

        return view('livewire.crm.dashboard', [
            'today' => $today,
            'todays' => Booking::with(['artist', 'client'])->occupying()
                ->overlapping($today, $today->addDay())->orderBy('starts_at')->get(),
            'upcomingCount' => Booking::where('status', BookingStatus::Confirmed)->where('starts_at', '>=', $today->addDay())->count(),
            // Who is working today, and until when.
            'working' => $artists->map(fn (Artist $a) => ['artist' => $a, 'windows' => $availability->workingWindows($a, $today)]),
        ])->title('Dashboard');
    }
}
