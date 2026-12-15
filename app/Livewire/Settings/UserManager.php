<?php

namespace App\Livewire\Settings;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pengguna')]
class UserManager extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    /** @var list<string> */
    public array $roles = [];

    public bool $is_active = true;

    public function edit(int $id): void
    {
        Gate::authorize('manage-users');
        $user = User::with('roles')->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->roles = $user->roles->pluck('slug')->all();
        $this->is_active = $user->is_active;
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'email', 'password', 'roles', 'is_active');
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('manage-users');
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'password' => [$this->editingId ? 'nullable' : 'required', Password::defaults()],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::enum(RoleName::class)],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($data) {
            // Kunci baris role Owner agar dua perubahan bersamaan tidak menghapus semua Owner.
            Role::where('slug', RoleName::Owner->value)->lockForUpdate()->first();

            $user = $this->editingId ? User::findOrFail($this->editingId) : new User;
            $keepsOwner = $data['is_active'] && in_array(RoleName::Owner->value, $data['roles'], true);

            if ($user->exists && $user->isOwner() && $user->is_active && ! $keepsOwner) {
                $otherOwners = User::whereKeyNot($user->id)
                    ->where('is_active', true)
                    ->whereHas('roles', fn ($query) => $query->where('slug', RoleName::Owner->value))
                    ->exists();

                if (! $otherOwners) {
                    throw ValidationException::withMessages(['roles' => 'Harus ada minimal satu Owner aktif.']);
                }
            }

            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            $user->is_active = $data['is_active'];

            if (filled($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();
            $user->syncRoles($data['roles']);
        });

        $this->cancel();
        $this->dispatch('toast', message: 'Pengguna disimpan.');
    }

    public function render(): View
    {
        return view('livewire.settings.user-manager', [
            'users' => User::with('roles')->orderBy('name')->paginate(10),
            'availableRoles' => RoleName::cases(),
        ]);
    }
}
