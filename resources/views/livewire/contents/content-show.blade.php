<div class="space-y-4">
    <div class="card">
        <p class="text-sm">{{ $content->content_code }} · {{ $content->status->label() }}</p>
        <h2 class="text-xl font-bold">{{ $content->title }}</h2>
        @if ($content->idea)<p class="text-sm">Dari ide: {{ $content->idea->title }}</p>@endif
    </div>

    <nav class="flex flex-wrap gap-2">
        @foreach (['overview' => 'Overview', 'script' => 'Script', 'storyboard' => 'Storyboard', 'assets' => 'Assets', 'production' => 'Production', 'qc' => 'Quality Control', 'approval' => 'Approval', 'publishing' => 'Publishing', 'activity' => 'Activity Log'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')"
                @class(['rounded-lg px-3 py-2', 'bg-navy text-white' => $tab === $key, 'bg-white' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </nav>

    @if ($tab === 'script')
        <livewire:scripts.script-editor :content="$content" :key="'editor-'.$content->id" />
    @elseif ($tab === 'storyboard')
        <livewire:storyboards.storyboard-editor :content-id="$content->id" :key="'sb-'.$content->id" />
    @elseif ($tab === 'assets')
        <livewire:assets.asset-list :content-id="$content->id" :key="'as-'.$content->id" />
    @elseif ($tab === 'production')
        <livewire:production.task-list :content-id="$content->id" :key="'pr-'.$content->id" />
    @elseif ($tab === 'qc')
        <livewire:quality.qc-checklist :content-id="$content->id" :key="'qc-'.$content->id" />
    @elseif ($tab === 'approval')
        <livewire:approvals.approval-review :content-id="$content->id" :key="'ap-'.$content->id" />
    @elseif ($tab === 'publishing')
        @php $publications = $content->publications()->get(); @endphp
        <div class="card space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold">Publikasi</h3>
                <a class="underline" href="{{ route('publishing.index', ['mode' => 'list']) }}">Buka Publishing Calendar</a>
            </div>
            <ul class="divide-y divide-navy/10 text-sm">
                @forelse ($publications as $item)
                    <li class="py-2" wire:key="cp-{{ $item->id }}">
                        {{ $item->platform->label() }} · <strong>{{ $item->publication_status->label() }}</strong>
                        @if ($item->scheduled_at) · jadwal {{ $item->scheduled_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB @endif
                        @if ($item->platform_video_url) · <a class="underline" href="{{ $item->platform_video_url }}" target="_blank" rel="noopener noreferrer">Buka video</a> @endif
                    </li>
                @empty
                    <li class="py-4 text-center">Belum ada publikasi. Konten yang sudah Approved bisa dijadwalkan di Publishing Calendar.</li>
                @endforelse
            </ul>
        </div>
    @elseif ($tab === 'activity')
        <div class="card">
            <ul class="divide-y divide-navy/10 text-sm">
                @forelse ($activities ?? [] as $log)
                    <li class="py-2" wire:key="log-{{ $log->id }}">
                        {{ $log->description }} · {{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                    </li>
                @empty
                    <li class="py-4 text-center">Belum ada aktivitas.</li>
                @endforelse
            </ul>
            {{ $activities?->links() }}
        </div>
    @else
        <form wire:submit="save" class="card space-y-3">
            <fieldset class="space-y-3" @cannot('edit-content') disabled @endcannot>
                @include('livewire.contents.fields')
            </fieldset>
            @can('edit-content')
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
            @endcan
            @can('delete-content')
                <button type="button" class="ml-3 text-sm text-red-700 underline" wire:click="delete" wire:confirm="Hapus konten ini?">Hapus konten</button>
            @endcan
        </form>
    @endif
</div>
