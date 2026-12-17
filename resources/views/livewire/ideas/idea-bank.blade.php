<div class="space-y-4">
    <div class="card grid gap-3 md:grid-cols-5">
        <input class="input md:col-span-2" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul atau hook">
        <select class="input" wire:model.live="filterCategory">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
        </select>
        <select class="input" wire:model.live="filterStatus">
            <option value="">Semua status</option>
            @foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
        </select>
        <select class="input" wire:model.live="sort">
            <option value="newest">Terbaru</option>
            <option value="oldest">Terlama</option>
            <option value="priority">Prioritas</option>
        </select>
    </div>
    <button type="button" class="btn" wire:click="create">Ide baru</button>
    <p class="text-sm" wire:loading>Memuat...</p>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($ideas as $idea)
            <article class="card space-y-2" wire:key="idea-{{ $idea->id }}">
                <p class="text-xs">{{ $idea->category->name }} · {{ $idea->status->label() }} · {{ $idea->priority->label() }}</p>
                <h3 class="font-semibold">{{ $idea->title }}</h3>
                <p class="text-sm">{{ Str::limit($idea->hook, 140) }}</p>
                <div class="flex flex-wrap gap-3 text-sm">
                    <button type="button" class="underline" wire:click="edit({{ $idea->id }})">Ubah</button>
                    @if ($idea->status === \App\Enums\IdeaStatus::Selected)
                        <button type="button" class="btn" wire:click="convert({{ $idea->id }})" wire:loading.attr="disabled">Convert to Content</button>
                    @endif
                    @if ($idea->content)
                        <a class="underline" href="{{ route('contents.show', $idea->content) }}">{{ $idea->content->content_code }}</a>
                    @endif
                    @if ($idea->status !== \App\Enums\IdeaStatus::Converted)
                        <button type="button" class="text-red-700 underline" wire:click="delete({{ $idea->id }})" wire:confirm="Hapus ide ini?">Hapus</button>
                    @endif
                </div>
            </article>
        @empty
            <p class="card md:col-span-2 xl:col-span-3 text-center">Belum ada ide yang cocok.</p>
        @endforelse
    </div>
    {{ $ideas->links() }}

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah ide' : 'Ide baru'">
            <form wire:submit="save" class="space-y-3">
                <x-field label="Judul" name="form.title"><input class="input" wire:model="form.title"></x-field>
                <x-field label="Kategori" name="form.category_id">
                    <select class="input" wire:model="form.category_id">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            @if ($category->is_active || (string) $category->id === $form['category_id'])
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </x-field>
                @foreach (['description' => 'Deskripsi', 'hook' => 'Hook', 'conflict' => 'Konflik', 'key_fact' => 'Fakta kunci', 'punchline' => 'Punchline', 'notes' => 'Catatan'] as $key => $label)
                    <x-field :label="$label" name="form.{{ $key }}"><textarea class="input" rows="2" wire:model="form.{{ $key }}"></textarea></x-field>
                @endforeach
                <x-field label="Nama karakter" name="form.character_name"><input class="input" wire:model="form.character_name"></x-field>
                <x-field label="Estimasi durasi (detik)" name="form.estimated_duration"><input class="input" type="number" min="1" wire:model="form.estimated_duration"></x-field>
                <x-field label="Prioritas" name="form.priority">
                    <select class="input" wire:model="form.priority">
                        @foreach ($priorities as $priority)<option value="{{ $priority->value }}">{{ $priority->label() }}</option>@endforeach
                    </select>
                </x-field>
                @if ($form['status'] !== 'converted')
                    <x-field label="Status" name="form.status">
                        <select class="input" wire:model="form.status">
                            <option value="new">New Idea</option>
                            <option value="selected">Selected</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </x-field>
                @endif
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
            </form>
        </x-modal>
    @endif
</div>
