<div class="space-y-4">
    <x-page-header title="Settings" subtitle="Studio-wide booking rules. Artists can override length, deposit and buffer on their own profile." />

    <div class="grid gap-4 xl:grid-cols-2">
        <x-card title="Booking rules">
            <form wire:submit="save" class="grid gap-3 sm:grid-cols-2">
                <x-field label="Consultation length (min)" :error="$errors->first('form.consultation_minutes')"><x-input type="number" wire:model="form.consultation_minutes" /></x-field>
                <x-field label="Consultation deposit (£)" :error="$errors->first('form.deposit')"><x-input type="number" step="0.01" wire:model="form.deposit" /></x-field>
                <x-field label="Buffer between bookings (min)" :error="$errors->first('form.buffer_minutes')"><x-input type="number" wire:model="form.buffer_minutes" /></x-field>
                <x-field label="Offer start times every" :error="$errors->first('form.slot_interval_minutes')">
                    <x-select wire:model="form.slot_interval_minutes">@foreach([10, 15, 20, 30, 60] as $m)<option value="{{ $m }}">{{ $m }} minutes</option>@endforeach</x-select>
                </x-field>
                <x-field label="Minimum notice (hours)" help="Earliest a client can book from now." :error="$errors->first('form.min_notice_hours')"><x-input type="number" wire:model="form.min_notice_hours" /></x-field>
                <x-field label="Book up to (days ahead)" :error="$errors->first('form.max_advance_days')"><x-input type="number" wire:model="form.max_advance_days" /></x-field>
                <x-field label="Hold a slot for (min)" help="While the client fills in the form and pays." :error="$errors->first('form.hold_minutes')"><x-input type="number" wire:model="form.hold_minutes" /></x-field>
                <div class="flex justify-end sm:col-span-2"><x-button>Save rules</x-button></div>
            </form>
        </x-card>

        <x-card title="Studio closures" :padding="false">
            <form wire:submit="addClosure" class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-4">
                <x-field label="First day" :error="$errors->first('closure.starts_on')"><x-input type="date" wire:model="closure.starts_on" /></x-field>
                <x-field label="Last day" :error="$errors->first('closure.ends_on')"><x-input type="date" wire:model="closure.ends_on" /></x-field>
                <x-field label="Reason"><x-input wire:model="closure.reason" placeholder="Bank holiday" /></x-field>
                <div class="flex items-end"><x-button class="w-full">Add closure</x-button></div>
            </form>
            @if($closures->isEmpty())
                <x-empty>No closures coming up.</x-empty>
            @else
                <x-table>
                    @foreach($closures as $c)
                        <tr>
                            <td class="font-medium">{{ $c->starts_on->format('D j M Y') }}@if(! $c->ends_on->equalTo($c->starts_on)) – {{ $c->ends_on->format('D j M Y') }}@endif</td>
                            <td>{{ $c->reason }}</td>
                            <td class="text-right"><x-button variant="ghost" size="sm" type="button" wire:click="removeClosure({{ $c->id }})" wire:confirm="Remove this closure?">Remove</x-button></td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
</div>
