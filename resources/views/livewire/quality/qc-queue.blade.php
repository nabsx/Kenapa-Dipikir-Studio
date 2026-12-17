<div class="space-y-6">
    <div class="card space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">Menunggu QC</h2>
            <input class="input max-w-xs" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul atau kode" aria-label="Cari">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr><th class="py-2">Kode</th><th>Judul</th><th>Kategori</th><th>Progres checklist</th><th></th></tr></thead>
                <tbody>
                @forelse ($queue as $content)
                    @php $review = $open->get($content->id); @endphp
                    <tr class="border-t border-navy/10" wire:key="qc-{{ $content->id }}">
                        <td class="py-2">{{ $content->content_code }}</td>
                        <td>{{ $content->title }}</td>
                        <td>{{ $content->category->name }}</td>
                        <td>
                            @if ($review)
                                Putaran {{ $review->round }}: {{ $review->checked_count }} dari {{ $review->results_count }} item diperiksa
                            @else
                                Belum dimulai
                            @endif
                        </td>
                        <td class="text-right"><a class="underline" href="{{ route('contents.show', ['content' => $content, 'tab' => 'qc']) }}">{{ $review ? 'Lanjutkan' : 'Buka' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center">Tidak ada konten yang menunggu QC.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $queue->links() }}
    </div>

    <div class="card space-y-3">
        <h2 class="font-semibold">Riwayat QC terbaru</h2>
        <ul class="divide-y divide-navy/10 text-sm">
            @forelse ($history as $row)
                <li class="py-2" wire:key="qh-{{ $row->id }}">
                    <a class="underline" href="{{ route('contents.show', ['content' => $row->content, 'tab' => 'qc']) }}">{{ $row->content->content_code }}</a>
                    · putaran {{ $row->round }} · <strong>{{ $row->result->label() }}</strong>
                    · {{ $row->reviewer?->name ?? '-' }} · {{ $row->reviewed_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                    @if ($row->invalidated_at) · <em>dibatalkan (video diganti)</em>@endif
                </li>
            @empty
                <li class="py-4 text-center">Belum ada riwayat QC.</li>
            @endforelse
        </ul>
    </div>
</div>
