<div class="space-y-4">
    @error('approval') <p role="alert" class="rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">{{ $message }}</p> @enderror

    <div class="card space-y-3">
        <h3 class="font-semibold">Tinjauan akhir</h3>
        <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
                <p class="text-sm font-medium">Video final</p>
                @if ($content->finalAsset)
                    <x-asset-preview :url="route('assets.file', $content->finalAsset)" kind="video" :name="$content->finalAsset->name" />
                @else
                    <p class="text-sm">Belum ada video final.</p>
                @endif
            </div>
            <div class="space-y-2">
                <p class="text-sm font-medium">Thumbnail</p>
                @if ($content->thumbnailAsset)
                    <x-asset-preview :url="route('assets.file', $content->thumbnailAsset)" kind="image" :name="$content->thumbnailAsset->name" />
                @else
                    <p class="text-sm">Belum ada thumbnail.</p>
                @endif
            </div>
        </div>
        <dl class="space-y-1 text-sm">
            <div><dt class="inline font-medium">Judul:</dt> <dd class="inline">{{ $content->title }}</dd></div>
            <div><dt class="inline font-medium">Platform:</dt> <dd class="inline">{{ $content->target_platform->label() }}</dd></div>
            <div><dt class="font-medium">Deskripsi:</dt> <dd class="whitespace-pre-line">{{ $content->description ?: '-' }}</dd></div>
        </dl>
    </div>

    <div class="card space-y-1 text-sm">
        <h3 class="font-semibold">Hasil QC</h3>
        @if ($review)
            <p>Putaran {{ $review->round }}: <strong>{{ $review->result->label() }}</strong> · {{ $review->passed_count }} dari {{ $review->results_count }} item lulus
                · {{ $review->reviewer?->name ?? '-' }} · {{ $review->reviewed_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</p>
            @if (! $qcValid)<p class="font-medium text-red-700">Hasil QC ini tidak berlaku untuk video final saat ini.</p>@endif
        @else
            <p>Belum ada hasil QC yang berlaku.</p>
        @endif
    </div>

    @if ($qcNotes->isNotEmpty() || $approvals->whereNotNull('approval_notes')->isNotEmpty())
        <div class="card space-y-2 text-sm">
            <h3 class="font-semibold">Catatan revisi sebelumnya</h3>
            <ul class="space-y-1">
                @foreach ($qcNotes as $note)<li wire:key="qn-{{ $note->id }}">QC putaran {{ $note->round }} ({{ $note->result->label() }}): {{ $note->notes }}</li>@endforeach
                @foreach ($approvals->whereNotNull('approval_notes') as $note)<li wire:key="an-{{ $note->id }}">{{ $note->approval_status->label() }}: {{ $note->approval_notes }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if ($awaiting)
        <div class="card space-y-3">
            <h3 class="font-semibold">Keputusan Owner</h3>
            @if ($canDecide)
                <label class="block text-sm">Catatan (wajib untuk Reject dan Request Revision)
                    <textarea class="input" rows="3" maxlength="5000" wire:model="decisionNotes"></textarea>
                </label>
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="btn" wire:click="approveContent" wire:loading.attr="disabled" wire:target="approveContent,rejectContent,requestChanges"
                        wire:confirm="Setujui konten ini? Konten tidak otomatis dipublikasikan.">Approve</button>
                    <button type="button" class="rounded-lg bg-red-200 px-4 py-2 font-medium text-red-900" wire:click="requestChanges" wire:loading.attr="disabled" wire:target="approveContent,rejectContent,requestChanges">Request Revision</button>
                    <button type="button" class="rounded-lg bg-red-200 px-4 py-2 font-medium text-red-900" wire:click="rejectContent" wire:loading.attr="disabled" wire:target="approveContent,rejectContent,requestChanges"
                        wire:confirm="Tolak konten ini dan kembalikan ke Revision?">Reject</button>
                </div>
            @else
                <p class="text-sm">Hanya Owner yang dapat menyetujui atau menolak.</p>
            @endif
        </div>
    @else
        <div class="card text-sm">Konten berstatus <strong>{{ $content->status->label() }}</strong>, tidak sedang menunggu approval.</div>
    @endif

    <div class="card space-y-2 text-sm">
        <h3 class="font-semibold">Riwayat approval</h3>
        <ul class="divide-y divide-navy/10">
            @forelse ($approvals as $row)
                <li class="py-2" wire:key="ar-{{ $row->id }}">
                    <strong>{{ $row->approval_status->label() }}</strong> · {{ $row->decider?->name ?? '-' }}
                    · {{ $row->approved_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                    @if ($row->invalidated_at) · <em>dibatalkan karena aset diganti</em>@endif
                    @if ($row->approval_notes)<br>Catatan: {{ $row->approval_notes }}@endif
                </li>
            @empty
                <li class="py-2 text-center">Belum ada keputusan.</li>
            @endforelse
        </ul>
    </div>
</div>
