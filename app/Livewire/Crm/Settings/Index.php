<?php

namespace App\Livewire\Crm\Settings;

use App\Models\Closure;
use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public array $form = [];

    public array $closure = ['starts_on' => '', 'ends_on' => '', 'reason' => ''];

    public function mount(): void
    {
        foreach (array_keys(Setting::DEFAULTS) as $key) {
            $this->form[$key] = Setting::int($key);
        }
        $this->form['deposit'] = number_format($this->form['deposit_pence'] / 100, 2, '.', '');
        unset($this->form['deposit_pence']);
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.consultation_minutes' => 'required|integer|min:5|max:480',
            'form.deposit' => 'required|numeric|min:0|max:10000',
            'form.buffer_minutes' => 'required|integer|min:0|max:240',
            'form.slot_interval_minutes' => 'required|integer|in:10,15,20,30,60',
            'form.min_notice_hours' => 'required|integer|min:0|max:720',
            'form.max_advance_days' => 'required|integer|min:1|max:730',
            'form.hold_minutes' => 'required|integer|min:3|max:60',
        ])['form'];

        $data['deposit_pence'] = (int) round($data['deposit'] * 100);
        unset($data['deposit']);
        foreach ($data as $key => $value) {
            Setting::put($key, (int) $value);
        }

        session()->flash('status', 'Booking rules saved.');
    }

    public function addClosure(): void
    {
        $data = $this->validate([
            'closure.starts_on' => 'required|date',
            'closure.ends_on' => 'required|date|after_or_equal:closure.starts_on',
            'closure.reason' => 'nullable|string|max:255',
        ], attributes: ['closure.starts_on' => 'first day', 'closure.ends_on' => 'last day'])['closure'];

        Closure::create($data);
        $this->closure = ['starts_on' => '', 'ends_on' => '', 'reason' => ''];
    }

    public function removeClosure(int $id): void
    {
        Closure::findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.crm.settings.index', [
            'closures' => Closure::whereDate('ends_on', '>=', today())->orderBy('starts_on')->get(),
        ])->title('Settings');
    }
}
