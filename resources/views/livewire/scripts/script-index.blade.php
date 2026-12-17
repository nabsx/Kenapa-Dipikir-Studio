<div class="space-y-4">
    <input class="input max-w-md" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul konten">
    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2">Konten</th><th>Versi</th><th>Status</th><th>Durasi</th></tr></thead>
            <tbody>
            @forelse ($contents as $content)
                <tr wire:key="row-{{ $content->id }}" class="border-t border-navy/10">
                    <td class="py-2"><a class="underline" href="{{ route('contents.show', ['content' => $content, 'tab' => 'script']) }}">{{ $content->content_code }} · {{ $content->title }}</a></td>
                    <td>{{ $content->latestScript ? 'v'.$content->latestScript->version : '-' }}</td>
                    <td>{{ $content->latestScript?->status->label() ?? 'Belum ada naskah' }}</td>
                    <td>{{ $content->latestScript ? $content->latestScript->estimated_duration.' dtk' : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center">Belum ada konten.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $contents->links() }}
</div>
