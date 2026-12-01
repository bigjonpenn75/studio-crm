<div class="space-y-4">
    <x-page-header :title="$artist->name" subtitle="Profile, booking rules and weekly hours">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('crm.artists.index')" wire:navigate><x-icon name="arrow-left" class="h-4 w-4" /> All artists</x-button>
            <x-button variant="danger" type="button" wire:click="archive" wire:confirm="Archive {{ $artist->name }}? They disappear from the booking form; past bookings are kept.">Archive</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 xl:grid-cols-2">
        <x-card title="Profile and booking rules">
            <form wire:submit="save" class="grid gap-3 sm:grid-cols-2">
                <x-field label="Name" :error="$errors->first('form.name')"><x-input wire:model="form.name" /></x-field>
                <x-field label="Booking link name" help="Used in this artist's booking form address." :error="$errors->first('form.slug')"><x-input wire:model="form.slug" /></x-field>
                <x-field label="Styles" help="Comma separated, e.g. Realism, Fine line" class="sm:col-span-2" :error="$errors->first('form.styles')"><x-input wire:model="form.styles" /></x-field>
                <x-field label="Bio" class="sm:col-span-2" :error="$errors->first('form.bio')"><x-textarea wire:model="form.bio" rows="4" /></x-field>
                <x-field label="Login" help="Lets this person use the artist app." class="sm:col-span-2" :error="$errors->first('form.user_id')">
                    <x-select wire:model="form.user_id">
                        <option value="">No login</option>
                        @foreach($logins as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach
                    </x-select>
                </x-field>
                <x-field label="Consultation length (min)" :help="'Blank = studio default ('.$defaults['consultation_minutes'].')'" :error="$errors->first('form.consultation_minutes')"><x-input type="number" wire:model="form.consultation_minutes" /></x-field>
                <x-field label="Consultation deposit (£)" :help="'Blank = studio default (£'.number_format($defaults['deposit'], 2).')'" :error="$errors->first('form.deposit')"><x-input type="number" step="0.01" wire:model="form.deposit" /></x-field>
                <x-field label="Buffer between bookings (min)" :help="'Blank = studio default ('.$defaults['buffer_minutes'].')'" :error="$errors->first('form.buffer_minutes')"><x-input type="number" wire:model="form.buffer_minutes" /></x-field>
                <label class="flex items-center gap-2 self-center text-sm"><input type="checkbox" wire:model="form.bookable" class="rounded"> Show on the public booking form</label>
                <div class="flex justify-end sm:col-span-2"><x-button>Save artist</x-button></div>
            </form>
        </x-card>

        <x-card title="Weekly working hours">
            <form wire:submit="saveHours" class="space-y-2">
                @foreach($days as $n => $label)
                    <div class="flex items-center gap-3">
                        <label class="flex w-32 items-center gap-2 text-sm font-medium"><input type="checkbox" wire:model.live="hours.{{ $n }}.on" class="rounded"> {{ $label }}</label>
                        @if($hours[$n]['on'])
                            <input type="time" wire:model="hours.{{ $n }}.start" aria-label="{{ $label }} start">
                            <span class="text-slate-400">to</span>
                            <input type="time" wire:model="hours.{{ $n }}.end" aria-label="{{ $label }} finish">
                        @else
                            <span class="py-2 text-sm text-slate-400">Not working</span>
                        @endif
                    </div>
                @endforeach
                @foreach($errors->get('hours.*') as $messages)<p class="text-xs text-rose-600">{{ $messages[0] }}</p>@endforeach
                <p class="pt-2 text-xs text-slate-500">The booking form only offers times inside these hours, minus bookings, approved absence and studio closures.</p>
                <div class="flex justify-end"><x-button>Save hours</x-button></div>
            </form>
        </x-card>
    </div>
</div>
