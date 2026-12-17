<div class="space-y-4">
    @error('qc') <p role="alert" class="rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">{{ $message }}</p> @enderror

    @if ($content->finalAsset)
        <div class="card space-y-2">
            <h3 class="font-semibold">Video final: {{ $content->finalAsset->name }}</h3>
            <x-asset-preview :url="route('assets.file', $content->finalAsset)" kind="video" :name="$content->finalAsset->name" />
        </div>
    @endif

    @if ($open)
        <div class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-semibold">QC putaran {{ $open->round }}</h3>
                <p class="text-sm">{{ $total - $unchecked }} dari {{ $total }} item diperiksa · {{ $failed }} gagal</p>
            </div>

            @foreach ($groups as $type => $rows)
                <section wire:key="grp-{{ $type }}" aria-label="Checklist {{ $type }}">
                    <h4 class="mb-2 font-medium">{{ \App\Enums\ChecklistType::from($type)->label() }}</h4>
                    <ul class="space-y-2">
                        @foreach ($rows as $row)
                            <li class="rounded-lg border border-navy/10 p-3" wire:key="item-{{ $row->id }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span>{{ $row->checklist_item }}</span>
                                    <span class="flex gap-1" role="group" aria-label="Hasil {{ $row->checklist_item }}">
                                        @if ($canReview)
                                            <button type="button" wire:click="markItem({{ $row->id }}, 'pass')" aria-pressed="{{ $row->is_passed === true ? 'true' : 'false' }}"
                                                @class(['rounded px-3 py-1 text-sm', 'bg-teal font-semibold' => $row->is_passed === true, 'bg-cream' => $row->is_passed !== true])>Lulus</button>
                                            <button type="button" wire:click="markItem({{ $row->id }}, 'fail')" aria-pressed="{{ $row->is_passed === false ? 'true' : 'false' }}"
                                                @class(['rounded px-3 py-1 text-sm', 'bg-red-200 font-semibold text-red-900' => $row->is_passed === false, 'bg-cream' => $row->is_passed !== false])>Gagal</button>
                                            <button type="button" wire:click="markItem({{ $row->id }}, 'unset')" class="px-2 text-sm underline">Reset</button>
                                        @else
                                            <span class="text-sm font-medium">{{ $row->is_passed === null ? 'Belum diperiksa' : ($row->is_passed ? 'Lulus' : 'Gagal') }}</span>
                                        @endif
                                    </span>
                                </div>
                                @if ($row->is_passed === null)<p class="mt-1 text-xs">Belum diperiksa (tidak dihitung lulus).</p>@endif
                                @if ($canReview)
                                    <textarea class="input mt-2 text-sm" rows="1" maxlength="2000" placeholder="Catatan item (opsional)" aria-label="Catatan {{ $row->checklist_item }}"
                                        wire:model="itemNotes.{{ $row->id }}" wire:blur="saveItemNote({{ $row->id }})"></textarea>
                                @elseif ($row->notes)
                                    <p class="mt-1 text-sm">Catatan: {{ $row->notes }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if ($canReview)
                <div class="space-y-3 border-t border-navy/10 pt-4">
                    <label class="block text-sm">Catatan keputusan (wajib untuk Failed dan Needs Revision)
                        <textarea class="input" rows="3" maxlength="5000" wire:model="decisionNotes"></textarea>
                    </label>
                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="btn" wire:click="finishQc('passed')" wire:loading.attr="disabled" wire:target="finishQc"
                            wire:confirm="Kirim ke Ready for Approval? Semua item harus sudah diperiksa dan lulus.">Passed</button>
                        <button type="button" class="rounded-lg bg-red-200 px-4 py-2 font-medium text-red-900" wire:click="finishQc('needs_revision')" wire:loading.attr="disabled" wire:target="finishQc">Needs Revision</button>
                        <button type="button" class="rounded-lg bg-red-200 px-4 py-2 font-medium text-red-900" wire:click="finishQc('failed')" wire:loading.attr="disabled" wire:target="finishQc">Failed</button>
                    </div>
                    <p class="text-xs">Failed dan Needs Revision mengembalikan konten ke Revision.</p>
                </div>
            @endif
        </div>
    @elseif ($inQc)
        <div class="card space-y-3">
            <p>Konten ini siap di-QC. Memulai QC membuat checklist baru dari item aktif saat ini.</p>
            @if ($canReview)
                <button type="button" class="btn" wire:click="startQc" wire:loading.attr="disabled" wire:target="startQc">Mulai QC</button>
            @else
                <p class="text-sm">Hanya Owner atau Reviewer yang bisa memulai QC.</p>
            @endif
        </div>
    @else
        <div class="card text-sm">
            Status konten: <strong>{{ $content->status->label() }}</strong>.
            @if ($latest) QC terakhir yang berlaku: putaran {{ $latest->round }}, {{ $latest->result->label() }}.
            @else QC dilakukan saat konten berstatus Ready for QC.
            @endif
        </div>
    @endif

    <livewire:quality.qc-history :content-id="$contentId" :key="'qh-'.$contentId" />
</div>
