<?php

namespace Database\Factories;

use App\Models\Artist;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Artist> */
class ArtistFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->name(), 'bookable' => true];
    }

    /** Works the same hours every listed weekday (default Tue–Sat 10:00–18:00). */
    public function working(string $start = '10:00', string $end = '18:00', array $weekdays = [2, 3, 4, 5, 6]): static
    {
        return $this->afterCreating(function (Artist $artist) use ($start, $end, $weekdays) {
            foreach ($weekdays as $day) {
                $artist->workingHours()->create(['weekday' => $day, 'start_time' => $start, 'end_time' => $end]);
            }
        });
    }
}
