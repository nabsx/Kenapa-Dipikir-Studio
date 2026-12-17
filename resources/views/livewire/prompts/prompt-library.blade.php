<div class="space-y-4">
    <div class="card grid items-center gap-3 md:grid-cols-4">
        <input class="input md:col-span-2" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama atau isi prompt">
        <select class="input" wire:model.live="filterCategory">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)<option value="{{ $category->value }}">{{ $category->label() }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="favoritesOnly"> Favorit saja</label>
    </div>
    <button type="button" class="btn" wire:click="create">Prompt baru</button>

    @forelse ($prompts as $prompt)
        <article class="card space-y-2" wire:key="prompt-{{ $prompt->id }}" x-data="{ copied: false }">
            <p class="text-xs">{{ $prompt->category->label() }} · v{{ $prompt->version }} · {{ $prompt->status === 'active' ? 'Aktif' : 'Arsip' }}</p>
            <h3 class="font-semibold">{{ $prompt->name }}</h3>
            <p class="text-sm">{{ $prompt->description }}</p>
            <pre x-ref="body" class="max-h-40 overflow-auto rounded-lg bg-cream p-3 text-xs whitespace-pre-wrap">{{ $prompt->prompt_content }}</pre>
            <div class="flex flex-wrap gap-3 text-sm">
                <button type="button" class="underline" x-on:click="navigator.clipboard.writeText($refs.body.textContent).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
                <button type="button" class="underline" wire:click="toggleFavorite({{ $prompt->id }})">{{ $prompt->is_favorite ? '★ Favorit' : '☆ Favoritkan' }}</button>
                <button type="button" class="underline" wire:click="edit({{ $prompt->id }})">Ubah</button>
                <button type="button" class="underline" wire:click="toggleHistory({{ $prompt->id }})">Riwayat</button>
                <button type="button" class="text-red-700 underline" wire:click="delete({{ $prompt->id }})" wire:confirm="Hapus prompt beserta semua versinya?">Hapus</button>
            </div>
            @if ($historyId === $prompt->id)
                @foreach ($history ?? [] as $version)
                    <details wire:key="history-{{ $version->id }}" class="text-sm">
                        <summary>v{{ $version->version }} · {{ $version->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</summary>
                        <pre class="whitespace-pre-wrap text-xs">{{ $version->prompt_content }}</pre>
                    </details>
                @endforeach
            @endif
        </article>
    @empty
        <p class="card text-center">Belum ada prompt. Mulai dengan menyimpan Master Visual Style Bible Anda.</p>
    @endforelse
    {{ $prompts->links() }}

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah prompt' : 'Prompt baru'">
            <form wire:submit="save" class="space-y-3">
                <x-field label="Nama" name="form.name"><input class="input" wire:model="form.name"></x-field>
                <x-field label="Kategori" name="form.category">
                    <select class="input" wire:model="form.category">
                        @foreach ($categories as $category)<option value="{{ $category->value }}">{{ $category->label() }}</option>@endforeach
                    </select>
                </x-field>
                <x-field label="Deskripsi" name="form.description"><textarea class="input" rows="2" wire:model="form.description"></textarea></x-field>
                <x-field label="Isi prompt" name="form.prompt_content"><textarea class="input font-mono" rows="10" wire:model="form.prompt_content"></textarea></x-field>
                <x-field label="Status" name="form.status">
                    <select class="input" wire:model="form.status">
                        <option value="active">Aktif</option>
                        <option value="archived">Arsip</option>
                    </select>
                </x-field>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
            </form>
        </x-modal>
    @endif
</div>
