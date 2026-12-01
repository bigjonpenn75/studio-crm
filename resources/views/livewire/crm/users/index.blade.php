<div class="space-y-4">
    <x-page-header title="Users" subtitle="Logins for studio admins, front desk and artists">
        <x-slot:actions><x-button type="button" wire:click="create"><x-icon name="plus" class="h-4 w-4" /> Add user</x-button></x-slot:actions>
    </x-page-header>

    @if($creating || $editing)
        <x-card :title="$creating ? 'New user' : 'Edit user'">
            <form wire:submit="save" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <x-field label="First name" :error="$errors->first('form.first_name')"><x-input wire:model="form.first_name" /></x-field>
                <x-field label="Last name" :error="$errors->first('form.last_name')"><x-input wire:model="form.last_name" /></x-field>
                <x-field label="Role" help="To give an artist their diary, link this login on the artist's profile.">
                    <x-select wire:model="form.role">@foreach($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</x-select>
                </x-field>
                <x-field label="Email (used to log in)" :error="$errors->first('form.email')"><x-input type="email" wire:model="form.email" /></x-field>
                <x-field label="Mobile (login codes are texted here)" :error="$errors->first('form.phone')"><x-input wire:model="form.phone" placeholder="07…" /></x-field>
                <x-field :label="$creating ? 'Password' : 'New password (leave blank to keep)'" :error="$errors->first('form.password')"><x-input type="password" wire:model="form.password" autocomplete="new-password" /></x-field>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.active" class="rounded"> Active</label>
                @error('form.active')<p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-3">{{ $message }}</p>@enderror
                <div class="flex justify-end gap-2 sm:col-span-2 lg:col-span-3"><x-button variant="secondary" type="button" wire:click="cancel">Cancel</x-button><x-button>Save user</x-button></div>
            </form>
        </x-card>
    @endif

    <x-card :padding="false">
        <x-table>
            <x-slot:head><th>Name</th><th>Role</th><th>Artist profile</th><th>Status</th><th></th></x-slot:head>
            @foreach($users as $u)
                <tr @class(['text-slate-400' => ! $u->active])>
                    <td class="font-medium">{{ $u->name }}<div class="text-xs font-normal text-slate-500">{{ $u->email }}</div></td>
                    <td>{{ $u->role->label() }}</td>
                    <td>{{ $u->artist?->name ?? '—' }}</td>
                    <td>@if($u->active)<x-badge color="green">Active</x-badge>@else<x-badge>Inactive</x-badge>@endif</td>
                    <td class="text-right"><x-button variant="secondary" size="sm" type="button" wire:click="edit({{ $u->id }})">Edit</x-button></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
