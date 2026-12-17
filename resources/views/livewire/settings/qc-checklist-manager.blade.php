<div class="grid gap-6 lg:grid-cols-3">
    <form wire:submit="saveItem" class="card h-fit space-y-3">
        <h2 class="font-semibold">{{ $editingId ? 'Ubah item' : 'Item baru' }}</h2>
        <label class="block text-sm">Jenis
            <select class="input" wire:model="type">
                @foreach ($types as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach
            </select>
        </label>
        @error('type') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="block text-sm">Item checklist
            <input class="input" type="text" maxlength="255" wire:model="item">
        </label>
        @error('item') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active"> Aktif</label>
        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="saveItem">Simpan</button>
        @if ($editingId)<button type="button" wire:click="cancelEdit" class="text-sm underline">Batal</button>@endif
        <p class="text-xs">Perubahan hanya berlaku untuk review QC berikutnya.</p>
    </form>

    <div class="space-y-4 lg:col-span-2">
        @foreach ($types as $option)
            <div class="card overflow-x-auto" wire:key="type-{{ $option->value }}">
                <h2 class="mb-2 font-semibold">Checklist {{ $option->label() }}</h2>
                <table class="w-full text-left text-sm">
                    <thead><tr><th class="py-2">Item</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($groups->get($option->value, collect()) as $row)
                        <tr class="border-t border-navy/10" wire:key="tpl-{{ $row->id }}">
                            <td class="py-2">{{ $row->item }}</td>
                            <td>{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td class="space-x-2 whitespace-nowrap text-right">
                                <button type="button" wire:click="shiftItem({{ $row->id }}, -1)" aria-label="Naikkan" class="underline">Naik</button>
                                <button type="button" wire:click="shiftItem({{ $row->id }}, 1)" aria-label="Turunkan" class="underline">Turun</button>
                                <button type="button" wire:click="toggleActive({{ $row->id }})" class="underline">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                <button type="button" wire:click="editItem({{ $row->id }})" class="underline">Ubah</button>
                                <button type="button" wire:click="deleteItem({{ $row->id }})" wire:confirm="Hapus item ini? Riwayat QC lama tetap utuh." class="text-red-700 underline">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center">Belum ada item.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
</div>
