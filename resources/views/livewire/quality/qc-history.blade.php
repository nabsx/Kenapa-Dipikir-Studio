<div class="card space-y-3">
    <h3 class="font-semibold">Riwayat QC</h3>
    <ul class="space-y-2 text-sm">
        @forelse ($reviews as $review)
            <li class="rounded-lg border border-navy/10 p-3" wire:key="rev-{{ $review->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span>
                        Putaran {{ $review->round }} · <strong>{{ $review->result->label() }}</strong>
                        @if ($review->invalidated_at) · <em>dibatalkan karena video final diganti</em>@endif
                        · {{ $review->passed_count }}/{{ $review->results_count }} item lulus
                    </span>
                    <button type="button" class="underline" wire:click="toggleReview({{ $review->id }})" aria-expanded="{{ $openId === $review->id ? 'true' : 'false' }}">
                        {{ $openId === $review->id ? 'Tutup' : 'Lihat item' }}
                    </button>
                </div>
                <p class="text-xs">{{ $review->reviewer?->name ?? '-' }}
                    @if ($review->reviewed_at) · {{ $review->reviewed_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}@endif</p>
                @if ($review->notes)<p class="mt-1">Catatan: {{ $review->notes }}</p>@endif

                @if ($openId === $review->id && $details)
                    <ul class="mt-2 space-y-1 border-t border-navy/10 pt-2">
                        @foreach ($details as $row)
                            <li wire:key="hd-{{ $row->id }}">
                                [{{ $row->is_passed === null ? 'Belum diperiksa' : ($row->is_passed ? 'Lulus' : 'Gagal') }}]
                                {{ $row->checklist_item }}@if ($row->notes) , catatan: {{ $row->notes }}@endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @empty
            <li class="py-2 text-center">Belum ada riwayat QC untuk konten ini.</li>
        @endforelse
    </ul>
</div>
