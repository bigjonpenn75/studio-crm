<?php

namespace App\Livewire\Crm\Artists;

use App\Models\Artist;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    public Artist $artist;

    public array $form = [];

    /** One row per weekday: ['on' => bool, 'start' => 'HH:MM', 'end' => 'HH:MM'] */
    public array $hours = [];

    public function mount(Artist $artist): void
    {
        $this->artist = $artist;
        $this->form = [
            'name' => $artist->name,
            'slug' => $artist->slug,
            'bio' => (string) $artist->bio,
            'styles' => implode(', ', $artist->styles ?? []),
            'user_id' => $artist->user_id ? (string) $artist->user_id : '',
            'consultation_minutes' => (string) $artist->consultation_minutes,
            'deposit' => $artist->deposit_pence === null ? '' : number_format($artist->deposit_pence / 100, 2, '.', ''),
            'buffer_minutes' => (string) $artist->buffer_minutes,
            'bookable' => $artist->bookable,
        ];

        $existing = $artist->workingHours->keyBy('weekday'); // the editor handles one period per day
        foreach (WorkingHour::DAYS as $n => $label) {
            $row = $existing->get($n);
            $this->hours[$n] = [
                'on' => (bool) $row,
                'start' => $row ? substr($row->start_time, 0, 5) : '10:00',
                'end' => $row ? substr($row->end_time, 0, 5) : '18:00',
            ];
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:150',
            'form.slug' => ['required', 'alpha_dash', 'max:150', Rule::unique('artists', 'slug')->ignore($this->artist->id)],
            'form.bio' => 'nullable|string|max:5000',
            'form.styles' => 'nullable|string|max:500',
            'form.user_id' => ['nullable', Rule::exists('users', 'id'), Rule::unique('artists', 'user_id')->ignore($this->artist->id)],
            'form.consultation_minutes' => 'nullable|integer|min:5|max:480',
            'form.deposit' => 'nullable|numeric|min:0|max:10000',
            'form.buffer_minutes' => 'nullable|integer|min:0|max:240',
            'form.bookable' => 'boolean',
        ], attributes: ['form.user_id' => 'login', 'form.slug' => 'booking link name'])['form'];

        $this->artist->update([
            'name' => trim($data['name']),
            'slug' => strtolower($data['slug']),
            'bio' => $data['bio'] ?: null,
            'styles' => collect(explode(',', (string) $data['styles']))->map(fn ($s) => trim($s))->filter()->values()->all() ?: null,
            'user_id' => $data['user_id'] ?: null,
            'consultation_minutes' => $data['consultation_minutes'] === '' ? null : (int) $data['consultation_minutes'],
            'deposit_pence' => ($data['deposit'] ?? '') === '' ? null : (int) round($data['deposit'] * 100),
            'buffer_minutes' => $data['buffer_minutes'] === '' ? null : (int) $data['buffer_minutes'],
            'bookable' => $data['bookable'],
        ]);

        session()->flash('status', 'Artist saved.');
        $this->redirectRoute('crm.artists.edit', $this->artist, navigate: true); // the slug may have changed
    }

    public function saveHours(): void
    {
        $this->validate([
            'hours.*.on' => 'boolean',
            'hours.*.start' => 'required|date_format:H:i',
            'hours.*.end' => 'required|date_format:H:i',
        ]);
        foreach ($this->hours as $n => $h) {
            if ($h['on'] && $h['end'] <= $h['start']) {
                $this->addError("hours.$n.end", WorkingHour::DAYS[$n].': finish must be after start.');

                return;
            }
        }

        DB::transaction(function () {
            $this->artist->workingHours()->delete();
            foreach ($this->hours as $n => $h) {
                if ($h['on']) {
                    $this->artist->workingHours()->create(['weekday' => $n, 'start_time' => $h['start'], 'end_time' => $h['end']]);
                }
            }
        });

        session()->flash('status', 'Working hours saved.');
    }

    public function archive()
    {
        $this->artist->delete();
        session()->flash('status', "{$this->artist->name} archived. Their past bookings are kept.");

        return $this->redirectRoute('crm.artists.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.crm.artists.edit', [
            'days' => WorkingHour::DAYS,
            'defaults' => ['consultation_minutes' => Setting::int('consultation_minutes'), 'deposit' => Setting::int('deposit_pence') / 100, 'buffer_minutes' => Setting::int('buffer_minutes')],
            // Logins not already linked to another artist.
            'logins' => User::active()->whereDoesntHave('artist', fn ($q) => $q->whereKeyNot($this->artist->id))->orderBy('first_name')->get(),
        ])->title($this->artist->name);
    }
}
