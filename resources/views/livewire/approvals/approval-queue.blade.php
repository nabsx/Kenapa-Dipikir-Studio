<div class="space-y-6">
    <div class="card space-y-3">
        <h2 class="font-semibold">Menunggu approval</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr><th class="py-2">Kode</th><th>Judul</th><th>Kategori</th><th>Hasil QC</th><th></th></tr></thead>
                <tbody>
                @forelse ($queue as $content)
                    @php $review = $reviews->get($content->id); @endphp
                    <tr class="border-t border-navy/10" wire:key="ap-{{ $content->id }}">
                        <td class="py-2">{{ $content->content_code }}</td>
                        <td>{{ $content->title }}</td>
                        <td>{{ $content->category->name }}</td>
                        <td>@if ($review) Putaran {{ $review->round }}: {{ $review->result->label() }} · {{ $review->reviewer?->name ?? '-' }} @else - @endif</td>
                        <td class="text-right"><a class="underline" href="{{ route('approvals.show', $content) }}">Tinjau</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center">Tidak ada konten yang menunggu approval.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $queue->links() }}
    </div>

    <div class="card space-y-3">
        <h2 class="font-semibold">Keputusan terbaru</h2>
        <ul class="divide-y divide-navy/10 text-sm">
            @forelse ($decisions as $row)
                <li class="py-2" wire:key="ad-{{ $row->id }}">
                    <a class="underline" href="{{ route('approvals.show', $row->content) }}">{{ $row->content->content_code }}</a>
                    · <strong>{{ $row->approval_status->label() }}</strong> · {{ $row->decider?->name ?? '-' }}
                    · {{ $row->approved_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                    @if ($row->invalidated_at) · <em>dibatalkan (video/thumbnail diganti)</em>@endif
                </li>
            @empty
                <li class="py-4 text-center">Belum ada keputusan.</li>
            @endforelse
        </ul>
    </div>
</div>
