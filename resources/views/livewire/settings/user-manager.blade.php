<div class="grid gap-6 lg:grid-cols-3">
    <form wire:submit="save" class="card h-fit space-y-3">
        <h2 class="font-semibold">{{ $editingId ? 'Ubah pengguna' : 'Pengguna baru' }}</h2>
        <label class="block text-sm">Nama <input class="input" type="text" wire:model="name"></label>
        @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="block text-sm">Email <input class="input" type="email" wire:model="email"></label>
        @error('email') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="block text-sm">Password {{ $editingId ? '(kosongkan jika tetap)' : '' }}
            <input class="input" type="password" wire:model="password" autocomplete="new-password">
        </label>
        @error('password') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <fieldset class="text-sm">
            <legend>Role</legend>
            @foreach ($availableRoles as $role)
                <label class="mr-3 inline-flex items-center gap-1">
                    <input type="checkbox" wire:model="roles" value="{{ $role->value }}"> {{ $role->label() }}
                </label>
            @endforeach
        </fieldset>
        @error('roles') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active"> Aktif</label>
        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
        @if ($editingId)
            <button type="button" wire:click="cancel" class="text-sm underline">Batal</button>
        @endif
    </form>

    <div class="card overflow-x-auto lg:col-span-2">
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2">Nama</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $user)
                <tr wire:key="user-{{ $user->id }}" class="border-t border-navy/10">
                    <td class="py-2">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->roles->pluck('name')->join(', ') }}</td>
                    <td>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="text-right"><button type="button" wire:click="edit({{ $user->id }})" class="underline">Ubah</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</div>
