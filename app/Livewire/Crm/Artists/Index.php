<?php

namespace App\Livewire\Crm\Artists;

use App\Models\Artist;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $name = '';

    public bool $showArchived = false;

    public function create()
    {
        $this->validate(['name' => 'required|string|max:150']);
        $artist = Artist::create(['name' => trim($this->name)]);

        return $this->redirectRoute('crm.artists.edit', $artist, navigate: true);
    }

    public function restore(int $id): void
    {
        Artist::onlyTrashed()->findOrFail($id)->restore();
    }

    public function render()
    {
        return view('livewire.crm.artists.index', [
            'artists' => Artist::with('user')->withCount('workingHours')->ordered()
                ->when($this->showArchived, fn ($q) => $q->withTrashed())->get(),
        ])->title('Artists');
    }
}
