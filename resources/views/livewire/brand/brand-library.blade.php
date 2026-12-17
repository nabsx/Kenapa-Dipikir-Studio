<div class="space-y-4">
    @can('manage-brand')
        <div wire:ignore class="card">
            <h2 class="mb-3 font-semibold">Unggah brand asset</h2>
            <form method="POST" action="{{ route('brand.store') }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-2">
                @csrf
                <label class="block text-sm">Nama <input class="input" name="name" maxlength="150" required></label>
                <label class="block text-sm">Kategori
                    <select class="input" name="category" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)<option value="{{ $category->value }}">{{ $category->label() }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm md:col-span-2">Deskripsi <textarea class="input" name="description" rows="2" maxlength="2000"></textarea></label>
                <label class="block text-sm md:col-span-2">File
                    <input class="input" type="file" name="file" accept="{{ $accept }}" required>
                    <span class="text-xs">Format: {{ $accept }} · maksimal {{ $maxMb }} MB</span>
                </label>
                <div class="md:col-span-2"><button type="submit" class="btn">Unggah</button></div>
            </form>
        </div>
    @endcan

    <select class="input max-w-xs" wire:model.live="filterCategory">
        <option value="">Semua kategori</option>
        @foreach ($categories as $category)<option value="{{ $category->value }}">{{ $category->label() }}</option>@endforeach
    </select>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($assets as $asset)
            <article class="card space-y-2" wire:key="brand-{{ $asset->id }}">
                <x-asset-preview :url="route('brand.file', $asset)" :kind="$asset->kind()" :name="$asset->name" />
                @if ($editingId === $asset->id)
                    <form wire:submit="saveBrand" class="space-y-2">
                        <x-field label="Nama" name="editName"><input class="input" wire:model="editName"></x-field>
                        <x-field label="Deskripsi" name="editDescription"><textarea class="input" rows="2" wire:model="editDescription"></textarea></x-field>
                        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="saveBrand">Simpan</button>
                        <button type="button" class="underline" wire:click="cancelBrand">Batal</button>
                    </form>
                @else
                    <h3 class="font-semibold">{{ $asset->name }}</h3>
                    <p class="text-xs">{{ $asset->category->label() }} · {{ strtoupper($asset->extension) }} · {{ $asset->humanSize() }} · {{ $asset->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</p>
                    @if ($asset->description)<p class="text-sm">{{ $asset->description }}</p>@endif
                    <div class="flex flex-wrap gap-3 text-sm">
                        <a class="underline" href="{{ route('brand.download', $asset) }}">Unduh</a>
                        @can('manage-brand')
                            <button type="button" class="underline" wire:click="editBrand({{ $asset->id }})">Ubah</button>
                            <button type="button" class="text-red-700 underline" wire:click="removeBrand({{ $asset->id }})" wire:confirm="Hapus brand asset ini? File akan dihapus permanen.">Hapus</button>
                        @endcan
                    </div>
                @endif
            </article>
        @empty
            <p class="card text-center md:col-span-2 xl:col-span-3">Belum ada brand asset.</p>
        @endforelse
    </div>
    {{ $assets->links() }}
</div>
