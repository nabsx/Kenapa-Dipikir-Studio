<div class="space-y-4">
    <div class="card grid gap-3 md:grid-cols-3">
        <input class="input" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul atau kode">
        <select class="input" wire:model.live="filterCategory">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
        </select>
        <p class="self-center text-sm">
            @if ($canDrag) Seret kartu atau gunakan menu "Pindahkan ke".
            @elseif ($canEdit) Seret dinonaktifkan saat filter aktif; gunakan menu "Pindahkan ke".
            @else Anda hanya dapat melihat board. @endif
        </p>
    </div>

    <div class="flex gap-4 overflow-x-auto pb-4">
        @foreach ($columns as $column)
            <section class="w-72 shrink-0" wire:key="column-{{ $column['status']->value }}" aria-label="{{ $column['status']->label() }}">
                <h2 class="mb-2 flex items-center justify-between rounded-lg bg-navy px-3 py-2 text-sm font-semibold text-white">
                    {{ $column['status']->label() }} <span class="rounded bg-white/20 px-2">{{ $column['total'] }}</span>
                </h2>
                <ul class="min-h-16 space-y-2 rounded-lg bg-navy/5 p-2"
                    @if ($canDrag) wire:sort="sortCard" wire:sort:group="board" wire:sort:group-id="{{ $column['status']->value }}" @endif>
                    @foreach ($column['cards'] as $card)
                        @php
                            $percent = \App\Models\ProductionTask::percent($card->done_tasks_count, $card->tasks_count);
                            $overdue = $card->deadline_at && $card->deadline_at->isPast() && $column['status'] !== \App\Enums\ContentStatus::Published;
                        @endphp
                        <li class="card space-y-2 p-3" wire:key="card-{{ $card->id }}" @if ($canDrag) wire:sort:item="{{ $card->id }}" @endif>
                            <p class="text-xs">{{ $card->content_code }} · {{ $card->category->name }}</p>
                            <a class="block font-medium underline" href="{{ route('contents.show', $card) }}">{{ $card->title }}</a>
                            <p class="text-xs">
                                Prioritas {{ $card->priority->label() }}
                                @if ($card->deadline_at)
                                    · <span @class(['font-semibold text-red-700' => $overdue])>{{ $card->deadline_at->timezone('Asia/Jakarta')->format('d M Y') }}{{ $overdue ? ' (lewat)' : '' }}</span>
                                @endif
                            </p>
                            @if ($card->tasks_count)
                                <div class="h-2 rounded bg-cream" title="{{ $card->done_tasks_count }} dari {{ $card->tasks_count }} tugas selesai">
                                    <div class="h-2 rounded bg-teal" style="width: {{ $percent }}%"></div>
                                </div>
                            @endif
                            @if ($canEdit && count($column['targets']))
                                <div wire:sort:ignore>
                                    <select class="input text-xs" aria-label="Pindahkan {{ $card->title }}" wire:change="moveTo({{ $card->id }}, $event.target.value)">
                                        <option value="">Pindahkan ke...</option>
                                        @foreach ($column['targets'] as $target)<option value="{{ $target->value }}">{{ $target->label() }}</option>@endforeach
                                    </select>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($column['total'] > $limit)
                    <p class="mt-1 text-xs">Menampilkan {{ $limit }} dari {{ $column['total'] }}. Gunakan pencarian untuk yang lain.</p>
                @endif
            </section>
        @endforeach
    </div>
</div>
