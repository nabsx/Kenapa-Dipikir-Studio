<div class="space-y-6">
    <div class="card flex flex-wrap items-center justify-between gap-3">
        <select class="input max-w-48" wire:model.live="platformFilter" aria-label="Filter platform">
            <option value="">Semua platform</option>
            @foreach ($platforms as $platform)<option value="{{ $platform->value }}">{{ $platform->label() }}</option>@endforeach
        </select>
        @if ($canManage)<button type="button" class="btn" wire:click="openCreate">Catat analytics</button>@endif
    </div>
    <p class="text-sm">Semua angka dicatat manual dari YouTube Studio atau TikTok. Setiap catatan adalah angka kumulatif pada tanggalnya; ringkasan memakai catatan terbaru per video dan platform.</p>

    @if ($summary['videos'] === 0)
        <div class="card py-10 text-center">Belum ada data analytics. Catat performa video yang sudah Published untuk mulai melihat ringkasan.</div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card"><p class="text-sm">Video dengan data</p><p class="text-3xl font-bold">{{ number_format($summary['videos'], 0, ',', '.') }}</p></div>
            <div class="card"><p class="text-sm">Total views</p><p class="text-3xl font-bold">{{ number_format($summary['views'], 0, ',', '.') }}</p></div>
            <div class="card"><p class="text-sm">Total engagement</p><p class="text-3xl font-bold">{{ number_format($summary['engagement'], 0, ',', '.') }}</p>
                <p class="text-xs">{{ number_format($summary['likes'], 0, ',', '.') }} like · {{ number_format($summary['comments'], 0, ',', '.') }} komentar · {{ number_format($summary['shares'], 0, ',', '.') }} share</p></div>
            <div class="card"><p class="text-sm">Subscriber didapat</p><p class="text-3xl font-bold">{{ number_format($summary['subscribers'], 0, ',', '.') }}</p></div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="card text-sm"><h2 class="font-semibold">Video terbaik (views)</h2>
                <p>{{ $summary['best']['content']->content_code }} · {{ $summary['best']['content']->title }}: {{ number_format($summary['best']['views'], 0, ',', '.') }} views</p></div>
            <div class="card text-sm"><h2 class="font-semibold">Performa terendah (views)</h2>
                @if ($summary['worst'])<p>{{ $summary['worst']['content']->content_code }} · {{ $summary['worst']['content']->title }}: {{ number_format($summary['worst']['views'], 0, ',', '.') }} views</p>
                @else<p>Perlu minimal dua video untuk dibandingkan.</p>@endif</div>
        </div>

        <div class="card overflow-x-auto">
            <h2 class="mb-2 font-semibold">Perbandingan video</h2>
            <table class="w-full text-left text-sm">
                <thead><tr><th class="py-2">Video</th><th>Platform</th><th class="text-right">Views</th><th class="text-right">Like</th><th class="text-right">Komentar</th><th class="text-right">Share</th><th class="text-right">Sub</th><th class="text-right">Update</th></tr></thead>
                <tbody>
                @foreach ($summary['perVideo'] as $row)
                    <tr class="border-t border-navy/10" wire:key="pv-{{ $row['content']->id }}">
                        <td class="py-2"><a class="underline" href="{{ route('contents.show', $row['content']) }}">{{ $row['content']->content_code }}</a> {{ $row['content']->title }}</td>
                        <td>{{ implode(', ', $row['platforms']) }}</td>
                        <td class="text-right">{{ number_format($row['views'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['likes'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['comments'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['shares'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['subscribers'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ $row['recorded_at']->format('d M Y') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card overflow-x-auto">
            <h2 class="mb-2 font-semibold">Performa per kategori</h2>
            <table class="w-full text-left text-sm">
                <thead><tr><th class="py-2">Kategori</th><th class="text-right">Video</th><th class="text-right">Views</th><th class="text-right">Engagement</th></tr></thead>
                <tbody>
                @foreach ($summary['byCategory'] as $row)
                    <tr class="border-t border-navy/10" wire:key="cat-{{ $row['name'] }}">
                        <td class="py-2">{{ $row['name'] }}</td><td class="text-right">{{ $row['videos'] }}</td>
                        <td class="text-right">{{ number_format($row['views'], 0, ',', '.') }}</td><td class="text-right">{{ number_format($row['engagement'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="card overflow-x-auto">
        <h2 class="mb-2 font-semibold">Riwayat pencatatan</h2>
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2">Tanggal</th><th>Video</th><th>Platform</th><th class="text-right">Views</th><th class="text-right">Like</th><th class="text-right">Komentar</th><th class="text-right">Share</th><th class="text-right">Sub</th><th>Dicatat oleh</th><th></th></tr></thead>
            <tbody>
            @forelse ($history as $row)
                <tr class="border-t border-navy/10" wire:key="an-{{ $row->id }}">
                    <td class="py-2">{{ $row->recorded_at->format('d M Y') }}</td>
                    <td>{{ $row->content->content_code }} {{ $row->content->title }}</td>
                    <td>{{ $row->platform->label() }}</td>
                    <td class="text-right">{{ number_format($row->views, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row->likes, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row->comments, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row->shares, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row->subscribers_gained, 0, ',', '.') }}</td>
                    <td>{{ $row->recorder?->name ?? '-' }}</td>
                    <td class="space-x-2 whitespace-nowrap text-right">
                        @if ($canManage)
                            <button type="button" class="underline" wire:click="editEntry({{ $row->id }})">Ubah</button>
                            <button type="button" class="text-red-700 underline" wire:click="deleteEntry({{ $row->id }})" wire:confirm="Hapus catatan ini?">Hapus</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-6 text-center">Belum ada catatan.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $history->links() }}
    </div>

    @if ($showForm)
        <x-modal title="{{ $editingId ? 'Ubah catatan analytics' : 'Catat analytics' }}">
            <form wire:submit="saveEntry" class="space-y-3">
                @error('analytics') <p role="alert" class="rounded-lg bg-red-100 px-3 py-2 text-sm text-red-800">{{ $message }}</p> @enderror
                <x-field label="Video (hanya yang Published)" name="form.content_id">
                    <select class="input" wire:model.live="form.content_id" @disabled($editingId)>
                        <option value="">Pilih video</option>
                        @foreach ($contents as $content)<option value="{{ $content->id }}">{{ $content->content_code }} · {{ $content->title }}</option>@endforeach
                    </select>
                </x-field>
                <x-field label="Platform" name="form.platform">
                    <select class="input" wire:model="form.platform" @disabled($editingId)>
                        @foreach ($platforms as $platform)
                            @if ($editingId || ! $form['content_id'] || in_array($platform->value, $publishedPlatforms, true))
                                <option value="{{ $platform->value }}">{{ $platform->label() }}</option>
                            @endif
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Tanggal pencatatan" name="form.recorded_at"><input class="input" type="date" max="{{ $today }}" wire:model="form.recorded_at"></x-field>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['views' => 'Views', 'likes' => 'Like', 'comments' => 'Komentar', 'shares' => 'Share', 'subscribers_gained' => 'Subscriber didapat'] as $field => $label)
                        <x-field :label="$label" :name="'form.'.$field"><input class="input" type="number" min="0" max="4000000000" step="1" wire:model="form.{{ $field }}"></x-field>
                    @endforeach
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="saveEntry">Simpan</button>
                    <button type="button" class="underline" wire:click="cancelForm">Batal</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
