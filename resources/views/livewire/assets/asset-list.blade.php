<div class="space-y-4">
    @can('edit-content')
        <div wire:ignore class="card" x-data="{ category: '', accept: @js($accept), limits: @js($limits) }">
            <h2 class="mb-3 font-semibold">Unggah aset</h2>
            <form method="POST" action="{{ route('assets.store') }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-2">
                @csrf
                <label class="block text-sm">Kode konten
                    <input class="input" name="content_code" value="{{ $content?->content_code ?? old('content_code') }}" @readonly($content) required placeholder="KDP-2026-0001">
                </label>
                <label class="block text-sm">Kategori
                    <select class="input" name="category" x-model="category" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)<option value="{{ $category->value }}">{{ $category->label() }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm">Nama (opsional)
                    <input class="input" name="name" maxlength="150">
                </label>
                @if ($content)
                    <label class="block text-sm">Scene (opsional)
                        <select class="input" name="storyboard_id">
                            <option value="">Tidak terkait scene</option>
                            @foreach ($scenes as $scene)<option value="{{ $scene->id }}">Scene {{ $scene->scene_number }}: {{ $scene->scene_title }}</option>@endforeach
                        </select>
                    </label>
                @endif
                <label class="block text-sm md:col-span-2">File
                    <input class="input" type="file" name="file" required :accept="accept[category] ?? ''">
                    <span class="text-xs" x-show="category" x-text="'Format: ' + accept[category] + ' · maksimal ' + limits[category] + ' MB'"></span>
                </label>
                <div class="md:col-span-2"><button type="submit" class="btn">Unggah</button></div>
            </form>
        </div>
    @endcan

    <div class="card grid gap-3 md:grid-cols-3">
        <input class="input" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama aset">
        <select class="input" wire:model.live="filterCategory">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)<option value="{{ $category->value }}">{{ $category->label() }}</option>@endforeach
        </select>
        @unless ($contentId)
            <input class="input" type="search" wire:model.live.debounce.400ms="filterContent" placeholder="Kode konten">
        @endunless
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($assets as $asset)
            @php
                $isFinal = $asset->content?->final_asset_id === $asset->id;
                $isThumb = $asset->content?->thumbnail_asset_id === $asset->id;
            @endphp
            <article class="card space-y-2" wire:key="asset-{{ $asset->id }}">
                <x-asset-preview :url="route('assets.file', $asset)" :kind="$asset->category->kind()" :name="$asset->name" />
                <h3 class="font-semibold">{{ $asset->name }}</h3>
                <p class="text-xs">
                    {{ $asset->category->label() }} · {{ strtoupper($asset->extension) }} · {{ $asset->humanSize() }}
                    @if ($isFinal) · <strong>Video final</strong>@endif
                    @if ($isThumb) · <strong>Thumbnail</strong>@endif
                </p>
                <p class="text-xs">
                    @if (! $contentId && $asset->content)
                        <a class="underline" href="{{ route('contents.show', ['content' => $asset->content, 'tab' => 'assets']) }}">{{ $asset->content->content_code }}</a> ·
                    @endif
                    @if ($asset->scene) Scene {{ $asset->scene->scene_number }} · @endif
                    {{ $asset->uploader?->name ?? '-' }} · {{ $asset->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                </p>
                <div class="flex flex-wrap gap-3 text-sm">
                    <a class="underline" href="{{ route('assets.download', $asset) }}">Unduh</a>
                    @can('edit-content')
                        @if ($asset->category === \App\Enums\AssetCategory::FinalVideo && ! $isFinal)
                            <button type="button" class="underline" wire:click="markFinal({{ $asset->id }})">Jadikan video final</button>
                        @endif
                        @if ($asset->category === \App\Enums\AssetCategory::Thumbnail && ! $isThumb)
                            <button type="button" class="underline" wire:click="markThumbnail({{ $asset->id }})">Jadikan thumbnail</button>
                        @endif
                        <button type="button" class="text-red-700 underline" wire:click="removeAsset({{ $asset->id }})" wire:confirm="Hapus aset ini? File akan dihapus permanen.">Hapus</button>
                    @endcan
                </div>
            </article>
        @empty
            <p class="card text-center md:col-span-2 xl:col-span-3">Belum ada aset.</p>
        @endforelse
    </div>
    {{ $assets->links() }}
</div>
