<div class="grid gap-6 lg:grid-cols-3">
    <form wire:submit="save" class="card h-fit space-y-3">
        <h2 class="font-semibold">{{ $editingId ? 'Ubah kategori' : 'Kategori baru' }}</h2>
        <label class="block text-sm">Nama
            <input class="input" type="text" wire:model="name">
        </label>
        @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active"> Aktif</label>
        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
        @if ($editingId)
            <button type="button" wire:click="cancel" class="text-sm underline">Batal</button>
        @endif
    </form>

    <div class="card overflow-x-auto lg:col-span-2">
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2">Nama</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($categories as $category)
                <tr wire:key="category-{{ $category->id }}" class="border-t border-navy/10">
                    <td class="py-2">{{ $category->name }}</td>
                    <td>{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="space-x-3 text-right">
                        <button type="button" wire:click="edit({{ $category->id }})" class="underline">Ubah</button>
                        <button type="button" wire:click="delete({{ $category->id }})" wire:confirm="Hapus kategori ini?" class="text-red-700 underline">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="py-6 text-center">Belum ada kategori.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
