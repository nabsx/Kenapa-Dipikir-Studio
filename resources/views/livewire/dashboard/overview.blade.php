@php
    $total = (int) $stats['Total video'];
    $done = (int) $stats['Published'];
    $production = (int) $stats['Dalam produksi'];
    $topStage = collect($overview)->filter(fn ($r) => in_array($r['label'], ['Pre-production', 'In Production', 'Rendering'], true) && $r['total'] > 0)->sortByDesc('total')->first();

    $groupOf = function (string $action): string {
        $prefix = strtok($action, '.');
        return match ($prefix) {
            'script', 'storyboard', 'idea', 'prompt' => 'naskah',
            'publication', 'analytics' => 'publikasi',
            default => 'produksi',
        };
    };
    $dotOf = ['naskah' => 'bg-ok', 'publikasi' => 'bg-teal', 'produksi' => 'bg-accent'];

    $secondary = [
        ['Ide konten', $stats['Ide konten'], 'ideas', 'edit-content'],
        ['Draft naskah', $stats['Draft naskah'], 'scripts.index', null],
        ['Menunggu QC', $stats['Menunggu QC'], 'quality.index', null],
        ['Menunggu approval', $stats['Menunggu approval'], 'approvals.index', null],
        ['Jadwal publikasi', $stats['Jadwal publikasi'], 'publishing.index', null],
    ];
    $nodeNames = array_keys($stages);
@endphp
<div class="flex flex-col gap-6">
    {{-- Tier 1: tiga KPI utama --}}
    <section aria-label="Ringkasan utama" class="flex flex-col gap-4">
        <div class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-3">
            <a href="{{ route('contents.index') }}" class="card flex h-full flex-col justify-between gap-4 !p-6 transition-colors hover:border-primary">
                <span class="text-sm font-medium text-mute">Total video</span>
                <div class="flex items-end justify-between gap-2">
                    <span class="font-display text-4xl font-bold tabular-nums">{{ $total }}</span>
                    <span class="text-[0.8125rem] text-mute">{{ $done }} selesai · {{ max(0, $total - $done) }} aktif</span>
                </div>
            </a>
            <a href="{{ route('production') }}" class="card flex h-full flex-col justify-between gap-4 !p-6 transition-colors hover:border-primary">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-medium text-mute">Dalam produksi</span>
                    @if ($topStage)<span class="rounded-full bg-warn-bg px-2 py-0.5 text-xs font-semibold text-warn-text">{{ $topStage['label'] }}</span>@endif
                </div>
                <div class="flex items-end justify-between gap-2">
                    <span class="font-display text-4xl font-bold tabular-nums">{{ $production }}</span>
                    <span class="font-mono text-xs text-mute">{{ $production === 1 ? '1 video' : $production.' video' }}</span>
                </div>
            </a>
            <a href="{{ route('analytics.index') }}" class="card flex h-full flex-col justify-between gap-4 !p-6 transition-colors hover:border-primary">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-medium text-mute">Published</span>
                    <span class="rounded-full bg-ok-bg px-2 py-0.5 text-xs font-semibold text-ok">Tayang</span>
                </div>
                <div class="flex items-end justify-between gap-2">
                    <span class="font-display text-4xl font-bold tabular-nums">{{ $done }}</span>
                    <span class="text-[0.8125rem] text-mute">Lihat analytics</span>
                </div>
            </a>
        </div>

        {{-- Tier 2: strip antrean --}}
        <div class="grid grid-cols-2 items-stretch gap-2 md:grid-cols-5">
            @foreach ($secondary as [$label, $value, $route, $gate])
                @if ($gate === null || auth()->user()->can($gate))
                    <a href="{{ route($route) }}" class="{{ $loop->last ? 'col-span-2 md:col-span-1' : '' }} flex items-center justify-between gap-2 rounded border border-line bg-white px-4 py-2 text-[0.8125rem] transition-colors hover:border-primary">
                        <span class="text-mute">{{ $label }}</span>
                        <span class="font-semibold tabular-nums">{{ $value }}</span>
                    </a>
                @else
                    <div class="{{ $loop->last ? 'col-span-2 md:col-span-1' : '' }} flex items-center justify-between gap-2 rounded border border-line bg-white px-4 py-2 text-[0.8125rem]">
                        <span class="text-mute">{{ $label }}</span>
                        <span class="font-semibold tabular-nums">{{ $value }}</span>
                    </div>
                @endif
            @endforeach
        </div>
    </section>

    <section class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-12">
        {{-- Production Overview --}}
        <article class="card flex flex-col gap-6 !p-6 lg:col-span-7">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-semibold">Production Overview</h2>
                    <p class="text-[0.8125rem] text-mute">Distribusi {{ $total }} video di seluruh {{ count($overview) }} tahap pipeline produksi.</p>
                </div>
                <a href="{{ route('production') }}" class="text-xs font-medium text-primary underline underline-offset-4 hover:text-side-hi">Buka Board</a>
            </header>

            <div class="flex flex-col gap-2 rounded bg-soft p-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium">Fokus Pipeline Saat Ini</span>
                    <span class="font-mono text-mute">{{ $total }} total video</span>
                </div>
                <ol class="relative flex items-start justify-between pt-1">
                    <span class="absolute left-4 right-4 top-[1.125rem] h-0.5 bg-line" aria-hidden="true"></span>
                    @foreach ($stages as $name => $n)
                        @php $last = $loop->last; @endphp
                        <li class="relative z-10 flex flex-col items-center gap-1">
                            <span @class([
                                'flex h-7 w-7 items-center justify-center rounded-full border-2 font-mono text-xs tabular-nums',
                                'border-line bg-white text-mute' => $n === 0,
                                'border-accent bg-warn-bg text-warn-text' => $n > 0 && ! $last,
                                'border-ok bg-ok-bg text-ok' => $n > 0 && $last,
                            ])>{{ $n }}</span>
                            <span @class(['text-xs font-semibold', 'text-mute' => $n === 0])>{{ $name }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="grid grid-cols-1 gap-x-6 gap-y-3 md:grid-cols-2">
                @foreach ($overview as $row)
                    @php $isDone = $row['label'] === 'Published'; $pct = $row['total'] / $max * 100; @endphp
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center justify-between text-[0.8125rem]">
                            <span @class(['text-mute' => $row['total'] === 0, 'font-medium' => $row['total'] > 0])>{{ $row['label'] }}</span>
                            <span class="font-mono text-xs tabular-nums">{{ $row['total'] }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-soft-2"><div @class(['h-full rounded-full', 'bg-ok' => $isDone, 'bg-accent' => ! $isDone]) style="width: {{ $pct }}%"></div></div>
                    </div>
                @endforeach
            </div>
        </article>

        {{-- Recent Activities --}}
        <article class="card flex flex-col justify-between gap-4 !p-6 lg:col-span-5"
                 x-data="{ filter: 'semua' }">
            <div class="flex flex-col gap-4">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="whitespace-nowrap font-display text-lg font-semibold">Recent Activities</h2>
                    <div class="flex items-center gap-1" role="group" aria-label="Filter aktivitas">
                        @foreach (['semua' => 'Semua', 'produksi' => 'Produksi', 'naskah' => 'Naskah', 'publikasi' => 'Publikasi'] as $key => $label)
                            <button type="button" x-on:click="filter = '{{ $key }}'"
                                    :class="filter === '{{ $key }}' ? 'bg-primary text-white' : 'bg-soft text-mute hover:text-navy'"
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold transition-colors">{{ $label }}</button>
                        @endforeach
                    </div>
                </header>

                <ul class="divide-y divide-line">
                    @forelse ($activities as $log)
                        @php $group = $groupOf($log->action); @endphp
                        <li class="flex items-center gap-2 py-2" data-group="{{ $group }}" wire:key="act-{{ $log->id }}"
                            x-show="filter === 'semua' || filter === '{{ $group }}'">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $dotOf[$group] }}" aria-hidden="true"></span>
                            <div class="flex min-w-0 flex-col gap-0.5">
                                <span class="text-sm">{{ $log->description }}</span>
                                <span class="truncate font-mono text-xs text-mute">{{ $log->content?->content_code ? $log->content->content_code.' · ' : '' }}{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->timezone('Asia/Jakarta')->format('d M H:i') }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-mute">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </div>
            <footer class="flex items-center justify-between border-t border-line pt-3 text-xs font-medium">
                <span class="text-mute">10 aktivitas terakhir</span>
                @can('view-activity-log')
                    <a href="{{ route('activity-log.index') }}" class="text-mute hover:text-navy">Activity Log</a>
                @endcan
            </footer>
        </article>
    </section>

    <section class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-2">
        <article class="card flex h-full flex-col justify-between gap-4 !p-6">
            <h2 class="font-display text-lg font-semibold">Upcoming Publishing</h2>
            @if ($upcoming->isEmpty())
                <div>
                    <p class="text-sm">Belum ada jadwal publikasi.</p>
                    <p class="text-[0.8125rem] text-mute">Jadwalkan video yang sudah selesai render agar rilis tepat waktu.</p>
                </div>
            @else
                <ul class="divide-y divide-line text-sm">
                    @foreach ($upcoming as $item)
                        <li class="py-2" wire:key="up-{{ $item->id }}">
                            <span class="font-mono text-xs text-mute">{{ $item->scheduled_at->timezone('Asia/Jakarta')->format('d M H:i') }} WIB · {{ $item->platform->label() }}</span><br>
                            {{ $item->content->content_code }} {{ $item->content->title }}
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('publishing.index') }}" class="inline-flex w-fit items-center rounded bg-soft px-4 py-2 text-xs font-medium text-primary transition-colors hover:bg-soft-2">Jadwalkan Publikasi</a>
        </article>

        <article class="card flex h-full flex-col justify-between gap-4 !p-6">
            <h2 class="font-display text-lg font-semibold">Performance Overview</h2>
            @if ($performance['videos'] === 0)
                <div>
                    <p class="text-sm">Belum ada data analytics.</p>
                    <p class="text-[0.8125rem] text-mute">Catat tayangan dan engagement dari halaman Analytics untuk melihat performa Shorts.</p>
                </div>
            @else
                <div>
                    <p class="text-[0.8125rem] text-mute">{{ $performance['videos'] }} video dengan data</p>
                    <p class="font-display text-3xl font-bold">{{ number_format($performance['views'], 0, ',', '.') }} <span class="font-sans text-sm font-normal text-mute">views</span></p>
                    <p class="text-sm">Engagement {{ number_format($performance['engagement'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-[0.8125rem] text-mute">Terbaik: {{ $performance['best']['content']->title }} ({{ number_format($performance['best']['views'], 0, ',', '.') }} views)</p>
                </div>
            @endif
            <a href="{{ route('analytics.index') }}" class="inline-flex w-fit items-center rounded bg-soft px-4 py-2 text-xs font-medium text-primary transition-colors hover:bg-soft-2">Buka Analytics</a>
        </article>
    </section>
</div>
