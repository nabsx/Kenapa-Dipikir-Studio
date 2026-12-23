@php
    $dots = [
        'planning' => 'bg-slate-400', 'script_approved' => 'bg-sky-500', 'pre_production' => 'bg-indigo-500',
        'in_production' => 'bg-curiosity', 'rendering' => 'bg-orange-500', 'revision' => 'bg-red-500',
        'ready_for_qc' => 'bg-purple-500', 'ready_for_approval' => 'bg-pink-500', 'approved' => 'bg-teal', 'published' => 'bg-emerald-600',
    ];
    $prio = [1 => 'bg-slate-100 text-slate-700', 2 => 'bg-amber-100 text-amber-800', 3 => 'bg-red-100 text-red-700'];
@endphp
<div class="space-y-4"
     x-data="{
        dragId: null, from: null, targets: [], over: null,
        start(e, id, from, targets) {
            this.dragId = id; this.from = from; this.targets = targets;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', String(id));
        },
        ok(status) { return this.dragId !== null && (status === this.from || this.targets.includes(status)); },
        clear() {
            this.dragId = null; this.from = null; this.targets = []; this.over = null;
            document.querySelectorAll('.kdp-drop-before, .kdp-drop-end').forEach(el => el.classList.remove('kdp-drop-before', 'kdp-drop-end'));
        },
        index(list, y) {
            const items = [...list.querySelectorAll('li[data-card]')].filter(li => li.dataset.card !== String(this.dragId));
            let i = 0;
            for (const li of items) { const r = li.getBoundingClientRect(); if (y > r.top + r.height / 2) i++; }
            return { i, items };
        },
        mark(list, y) {
            const { i, items } = this.index(list, y);
            document.querySelectorAll('.kdp-drop-before, .kdp-drop-end').forEach(el => el.classList.remove('kdp-drop-before', 'kdp-drop-end'));
            if (i < items.length) items[i].classList.add('kdp-drop-before'); else list.classList.add('kdp-drop-end');
        },
        over_(e, status) {
            if (!this.ok(status)) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            this.over = status;
            this.mark(e.currentTarget, e.clientY);
        },
        drop(e, status) {
            if (!this.ok(status)) { this.clear(); return; }
            e.preventDefault();
            const id = this.dragId;
            const { i } = this.index(e.currentTarget, e.clientY);
            this.clear();
            this.$wire.sortCard(id, i, status);
        },
     }">
    <div class="card grid gap-3 md:grid-cols-3">
        <input class="input !mt-0" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul atau kode" aria-label="Cari">
        <select class="input !mt-0" wire:model.live="filterCategory" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
        </select>
        <p class="self-center text-sm text-navy/70">
            @if ($canDrag) Seret kartu ke kolom lain. Kolom yang boleh dituju menyala saat kartu diseret; atau pakai menu "Pindahkan ke".
            @elseif ($canEdit) Seret dinonaktifkan saat filter aktif; gunakan menu "Pindahkan ke".
            @else Anda hanya dapat melihat board. @endif
        </p>
    </div>

    <div class="flex items-start gap-4 overflow-x-auto pb-4">
        @foreach ($columns as $column)
            @php $value = $column['status']->value; $targetValues = collect($column['targets'])->map(fn ($t) => $t->value)->values(); @endphp
            <section class="w-72 shrink-0 transition-opacity" wire:key="column-{{ $value }}" aria-label="{{ $column['status']->label() }}"
                     :class="dragId !== null && !ok('{{ $value }}') ? 'opacity-40' : ''">
                <h2 class="mb-2 flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-semibold shadow-sm ring-1 ring-navy/10">
                    <span class="h-2.5 w-2.5 rounded-full {{ $dots[$value] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                    <span class="flex-1">{{ $column['status']->label() }}</span>
                    <span class="rounded-full bg-navy/10 px-2 text-xs leading-5">{{ $column['total'] }}</span>
                </h2>
                <ul class="kdp-board-col min-h-24 max-h-[calc(100vh-16rem)] space-y-2 overflow-y-auto overscroll-contain rounded-xl bg-navy/5 p-2 transition-shadow"
                    :class="dragId !== null && ok('{{ $value }}') ? (over === '{{ $value }}' ? 'ring-2 ring-curiosity bg-curiosity/10' : 'ring-2 ring-teal/50') : ''"
                    @if ($canDrag)
                        x-on:dragover="over_($event, '{{ $value }}')"
                        x-on:dragleave="if (!$event.currentTarget.contains($event.relatedTarget)) { over = null; $event.currentTarget.classList.remove('kdp-drop-end'); }"
                        x-on:drop="drop($event, '{{ $value }}')"
                    @endif>
                    @forelse ($column['cards'] as $card)
                        @php
                            $percent = \App\Models\ProductionTask::percent($card->done_tasks_count, $card->tasks_count);
                            $overdue = $card->deadline_at && $card->deadline_at->isPast() && $column['status'] !== \App\Enums\ContentStatus::Published;
                        @endphp
                        <li class="card space-y-2 !rounded-xl p-3 transition-shadow hover:shadow-md {{ $canDrag ? 'cursor-grab active:cursor-grabbing' : '' }}"
                            wire:key="card-{{ $card->id }}" data-card="{{ $card->id }}"
                            @if ($canDrag)
                                draggable="true"
                                x-on:dragstart="start($event, {{ $card->id }}, '{{ $value }}', @js($targetValues))"
                                x-on:dragend="clear()"
                                :class="dragId === {{ $card->id }} ? 'opacity-40' : ''"
                            @endif>
                            <div class="flex items-center justify-between gap-2 text-xs text-navy/60">
                                <span class="font-mono">{{ $card->content_code }}</span>
                                <span class="truncate">{{ $card->category->name }}</span>
                            </div>
                            <a class="block font-medium leading-snug hover:underline" draggable="false" href="{{ route('contents.show', $card) }}">{{ $card->title }}</a>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-full px-2 py-0.5 font-medium {{ $prio[$card->priority->value] ?? $prio[2] }}">{{ $card->priority->label() }}</span>
                                @if ($card->deadline_at)
                                    <span @class(['rounded-full px-2 py-0.5', 'bg-red-100 font-semibold text-red-700' => $overdue, 'bg-navy/5 text-navy/70' => ! $overdue])>{{ $card->deadline_at->timezone('Asia/Jakarta')->format('d M Y') }}{{ $overdue ? ' (lewat)' : '' }}</span>
                                @endif
                            </div>
                            @if ($card->tasks_count)
                                <div class="h-1.5 rounded-full bg-cream" title="{{ $card->done_tasks_count }} dari {{ $card->tasks_count }} tugas selesai">
                                    <div class="h-1.5 rounded-full bg-teal" style="width: {{ $percent }}%"></div>
                                </div>
                            @endif
                            @if ($canEdit && count($column['targets']))
                                <select class="input !mt-1 text-xs" aria-label="Pindahkan {{ $card->title }}"
                                        x-on:mouseenter="$el.closest('li').draggable = false" x-on:mouseleave="$el.closest('li').draggable = {{ $canDrag ? 'true' : 'false' }}"
                                        wire:change="moveTo({{ $card->id }}, $event.target.value)">
                                    <option value="">Pindahkan ke...</option>
                                    @foreach ($column['targets'] as $target)<option value="{{ $target->value }}">{{ $target->label() }}</option>@endforeach
                                </select>
                            @endif
                        </li>
                    @empty
                        <li class="rounded-lg border border-dashed border-navy/15 px-3 py-6 text-center text-xs text-navy/40" wire:key="empty-{{ $value }}">Kosong</li>
                    @endforelse
                </ul>
                @if ($column['total'] > $limit)
                    <p class="mt-1 text-xs">Menampilkan {{ $limit }} dari {{ $column['total'] }}. Gunakan pencarian untuk yang lain.</p>
                @endif
            </section>
        @endforeach
    </div>
</div>
