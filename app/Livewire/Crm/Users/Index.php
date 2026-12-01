<?php

namespace App\Livewire\Crm\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public ?int $editing = null;

    public bool $creating = false;

    public array $form = [];

    public function create(): void
    {
        $this->form = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'role' => UserRole::FrontDesk->value, 'active' => true, 'password' => ''];
        $this->creating = true;
        $this->editing = null;
    }

    public function edit(int $id): void
    {
        $u = User::findOrFail($id);
        $this->form = [...$u->only(['first_name', 'last_name', 'email', 'phone', 'active']), 'role' => $u->role->value, 'password' => ''];
        $this->editing = $id;
        $this->creating = false;
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->creating = false;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.first_name' => 'required|string|max:100',
            'form.last_name' => 'required|string|max:100',
            'form.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editing)],
            'form.phone' => 'nullable|string|max:30',
            'form.role' => ['required', Rule::enum(UserRole::class)],
            'form.active' => 'boolean',
            'form.password' => [$this->creating ? 'required' : 'nullable', 'string', 'min:10'],
        ])['form'];

        if (($data['password'] ?? '') === '') {
            unset($data['password']);
        }
        $data['email'] = strtolower($data['email']);

        if ($this->creating) {
            User::create($data);
            session()->flash('status', 'User created.');
        } else {
            $user = User::findOrFail($this->editing);
            if ($user->id === auth()->id() && (! $data['active'] || $data['role'] !== UserRole::Admin->value)) {
                $this->addError('form.active', 'You cannot deactivate or demote your own account.');

                return;
            }
            $user->update($data);
            session()->flash('status', 'User updated.');
        }
        $this->cancel();
    }

    public function render()
    {
        return view('livewire.crm.users.index', [
            'users' => User::with('artist')->orderBy('active', 'desc')->orderBy('first_name')->get(),
            'roles' => UserRole::cases(),
        ])->title('Users');
    }
}
