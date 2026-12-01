<div class="space-y-4">
    <x-page-header title="Artists" subtitle="Profiles, working hours and booking rules">
        <x-slot:actions>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model.live="showArchived" class="rounded"> Show archived</label>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Add an artist">
        <form wire:submit="create" class="flex flex-wrap items-start gap-3">
            <x-field class="min-w-64 flex-1" :error="$errors->first('name')"><x-input wire:model="name" placeholder="Artist name" /></x-field>
            <x-button><x-icon name="plus" class="h-4 w-4" /> Add artist</x-button>
        </form>
    </x-card>

    <x-card :padding="false">
        @if($artists->isEmpty())
            <x-empty>No artists yet.</x-empty>
        @else
            <x-table>
                <x-slot:head><th>Artist</th><th>Login</th><th>Consultation</th><th>Deposit</th><th>Hours</th><th>Status</th><th></th></x-slot:head>
                @foreach($artists as $a)
                    <tr @class(['text-slate-400' => $a->trashed()])>
                        <td class="font-medium">{{ $a->name }}</td>
                        <td>{{ $a->user?->email ?? '—' }}</td>
                        <td>{{ $a->consultationMinutes() }} min</td>
                        <td>£{{ number_format($a->depositPence() / 100, 2) }}</td>
                        <td>@if($a->working_hours_count)<x-badge color="green">Set</x-badge>@else<x-badge color="amber">Not set</x-badge>@endif</td>
                        <td>
                            @if($a->trashed())<x-badge>Archived</x-badge>
                            @elseif($a->bookable)<x-badge color="green">Bookable</x-badge>
                            @else<x-badge color="amber">Hidden</x-badge>@endif
                        </td>
                        <td class="text-right">
                            @if($a->trashed())
                                <x-button variant="secondary" size="sm" type="button" wire:click="restore({{ $a->id }})">Restore</x-button>
                            @else
                                <x-button variant="secondary" size="sm" :href="route('crm.artists.edit', $a)" wire:navigate>Edit</x-button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>
</div>
