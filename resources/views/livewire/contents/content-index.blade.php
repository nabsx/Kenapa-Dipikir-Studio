<div class="space-y-4">
    <div class="card grid gap-3 md:grid-cols-4">
        <input class="input md:col-span-2" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul atau kode">
        <select class="input" wire:model.live="filterCategory">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
        </select>
        <select class="input" wire:model.live="filterStatus">
            <option value="">Semua status</option>
            @foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
        </select>
    </div>
    @can('edit-content')
        <button type="button" class="btn" wire:click="create">Konten baru</button>
    @endcan

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2">Kode</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Prioritas</th><th>Deadline</th></tr></thead>
            <tbody>
            @forelse ($contents as $content)
                <tr wire:key="content-{{ $content->id }}" class="border-t border-navy/10">
                    <td class="py-2 whitespace-nowrap">{{ $content->content_code }}</td>
                    <td><a class="underline" href="{{ route('contents.show', $content) }}">{{ $content->title }}</a></td>
                    <td>{{ $content->category->name }}</td>
                    <td>{{ $content->status->label() }}</td>
                    <td>{{ $content->priority->label() }}</td>
                    <td>{{ $content->deadline_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center">Belum ada konten.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $contents->links() }}

    @if ($showForm)
        <x-modal title="Konten baru">
            <form wire:submit="save" class="space-y-3">
                @include('livewire.contents.fields')
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
            </form>
        </x-modal>
    @endif
</div>
