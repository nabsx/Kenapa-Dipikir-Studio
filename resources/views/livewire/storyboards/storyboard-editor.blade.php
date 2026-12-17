<div class="space-y-4">
    <div class="card flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm">
            {{ $scenes->count() }} scene · total {{ $totalDuration }} detik
            @if ($content->target_duration) · target {{ $content->target_duration }} detik @endif
        </p>
        <div class="flex flex-wrap gap-3">
            <button type="button" class="underline" wire:click="togglePreview">{{ $previewMode ? 'Mode edit' : 'Preview storyboard' }}</button>
            @can('edit-content')
                <button type="button" class="btn" wire:click="addScene">Tambah scene</button>
            @endcan
        </div>
    </div>

    @if ($scenes->isEmpty())
        <p class="card text-center">Belum ada scene. Scene pertama diperlukan sebelum konten masuk In Production.</p>
    @elseif ($previewMode)
        <ol class="space-y-3">
            @foreach ($scenes as $scene)
                <li class="card space-y-1" wire:key="preview-{{ $scene->id }}">
                    <p class="text-xs">Scene {{ $scene->scene_number }} · {{ $scene->duration ? $scene->duration.' detik' : 'durasi belum diisi' }}</p>
                    <h3 class="font-semibold">{{ $scene->scene_title }}</h3>
                    @if ($scene->narration)<p class="text-sm"><strong>Narasi:</strong> {{ $scene->narration }}</p>@endif
                    @if ($scene->visual_description)<p class="text-sm"><strong>Visual:</strong> {{ $scene->visual_description }}</p>@endif
                    @if ($scene->camera_direction)<p class="text-sm"><strong>Kamera:</strong> {{ $scene->camera_direction }}</p>@endif
                </li>
            @endforeach
        </ol>
    @else
        <ul class="space-y-3" @can('edit-content') wire:sort="sortScenes" @endcan>
            @foreach ($scenes as $scene)
                <li class="card" wire:key="scene-{{ $scene->id }}" @can('edit-content') wire:sort:item="{{ $scene->id }}" @endcan>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex gap-3">
                            @can('edit-content')
                                <span wire:sort:handle class="cursor-grab select-none" title="Seret untuk mengubah urutan" aria-hidden="true">&#8942;&#8942;</span>
                            @endcan
                            <div>
                                <p class="text-xs">Scene {{ $scene->scene_number }} · {{ $scene->status->label() }} · {{ $scene->duration ? $scene->duration.' detik' : '-' }}</p>
                                <h3 class="font-semibold">{{ $scene->scene_title }}</h3>
                                <p class="text-sm">{{ \Illuminate\Support\Str::limit($scene->narration, 160) }}</p>
                            </div>
                        </div>
                        @can('edit-content')
                            <div class="flex flex-wrap gap-3 text-sm" wire:sort:ignore>
                                <button type="button" class="underline" wire:click="moveScene({{ $scene->id }}, -1)" @disabled($loop->first) aria-label="Naikkan scene">Naik</button>
                                <button type="button" class="underline" wire:click="moveScene({{ $scene->id }}, 1)" @disabled($loop->last) aria-label="Turunkan scene">Turun</button>
                                <button type="button" class="underline" wire:click="editScene({{ $scene->id }})">Ubah</button>
                                <button type="button" class="underline" wire:click="duplicateScene({{ $scene->id }})">Duplikat</button>
                                <button type="button" class="text-red-700 underline" wire:click="deleteScene({{ $scene->id }})" wire:confirm="Hapus scene ini?">Hapus</button>
                            </div>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah scene' : 'Scene baru'">
            <form wire:submit="saveScene" class="space-y-3">
                <x-field label="Judul scene" name="form.scene_title"><input class="input" wire:model="form.scene_title"></x-field>
                <x-field label="Narasi" name="form.narration"><textarea class="input" rows="3" wire:model="form.narration"></textarea></x-field>
                <x-field label="Deskripsi visual" name="form.visual_description"><textarea class="input" rows="3" wire:model="form.visual_description"></textarea></x-field>
                <x-field label="Prompt gambar" name="form.image_prompt"><textarea class="input font-mono" rows="3" wire:model="form.image_prompt"></textarea></x-field>
                <x-field label="Prompt animasi" name="form.animation_prompt"><textarea class="input font-mono" rows="3" wire:model="form.animation_prompt"></textarea></x-field>
                <x-field label="Arahan kamera" name="form.camera_direction"><textarea class="input" rows="2" wire:model="form.camera_direction"></textarea></x-field>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field label="Durasi (detik)" name="form.duration"><input class="input" type="number" min="1" wire:model="form.duration"></x-field>
                    <x-field label="Status" name="form.status">
                        <select class="input" wire:model="form.status">
                            @foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
                        </select>
                    </x-field>
                </div>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="saveScene">Simpan</button>
            </form>
        </x-modal>
    @endif
</div>
