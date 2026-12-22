@php
    $user = auth()->user();
    // Jumlah antrean untuk lencana di menu. Dua query ringan per halaman.
    $queue = \App\Models\Content::query()->toBase()->whereNull('deleted_at')
        ->whereIn('status', ['ready_for_qc', 'ready_for_approval'])
        ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

    $menu = [
        'Utama' => [
            ['route' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],
        ],
        'Perencanaan' => [
            ['route' => 'ideas', 'icon' => 'ideas', 'label' => 'Idea Bank', 'can' => 'edit-content'],
            ['route' => 'contents.index', 'icon' => 'contents', 'label' => 'Semua Konten', 'match' => 'contents.*'],
            ['route' => 'scripts.index', 'icon' => 'scripts', 'label' => 'Naskah'],
            ['route' => 'storyboards.index', 'icon' => 'storyboards', 'label' => 'Storyboard'],
            ['route' => 'prompts', 'icon' => 'prompts', 'label' => 'Prompt Library', 'can' => 'edit-content'],
        ],
        'Produksi' => [
            ['route' => 'production', 'icon' => 'production', 'label' => 'Production Board'],
            ['route' => 'assets.index', 'icon' => 'assets', 'label' => 'Asset Manager'],
            ['route' => 'brand.index', 'icon' => 'brand', 'label' => 'Brand Assets'],
        ],
        'Review' => [
            ['route' => 'quality.index', 'icon' => 'quality', 'label' => 'Quality Control', 'badge' => $queue->get('ready_for_qc')],
            ['route' => 'approvals.index', 'icon' => 'approval', 'label' => 'Approval Center', 'match' => 'approvals.*', 'badge' => $queue->get('ready_for_approval')],
        ],
        'Publikasi' => [
            ['route' => 'publishing.index', 'icon' => 'publishing', 'label' => 'Publishing Calendar'],
            ['route' => 'analytics.index', 'icon' => 'analytics', 'label' => 'Analytics'],
        ],
        'Sistem' => [
            ['route' => 'activity-log.index', 'icon' => 'activity', 'label' => 'Activity Log', 'can' => 'view-activity-log'],
            ['route' => 'settings.users', 'icon' => 'users', 'label' => 'Pengguna', 'can' => 'manage-settings'],
            ['route' => 'settings.categories', 'icon' => 'tag', 'label' => 'Kategori', 'can' => 'manage-settings'],
            ['route' => 'settings.qc-checklist', 'icon' => 'checklist', 'label' => 'Checklist QC', 'can' => 'manage-settings'],
        ],
    ];

    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Studio' }} | Kenapa Dipikir?</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@500&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page text-navy antialiased">
<div x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:keydown.window="if ((($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k')) { $event.preventDefault(); open = true; $nextTick(() => document.getElementById('quick-search').focus()) }" class="min-h-screen lg:flex">
    {{-- Latar gelap saat menu mobile terbuka --}}
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-navy/60 lg:hidden" x-on:click="open = false" aria-hidden="true"></div>

    <aside id="sidebar" aria-label="Menu utama"
           class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col bg-side text-white shadow-xl border-r border-side-hi transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:translate-x-0 lg:shadow-none"
           :class="open ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-side-hi px-5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-lg font-bold tracking-tight">
                <img src="{{ asset('images/logo.png') }}" alt="" width="36" height="36" class="h-9 w-9 rounded-full">
                <span class="flex flex-col leading-tight"><span class="text-[0.9375rem] font-semibold">Kenapa Dipikir</span><span class="text-xs font-semibold text-side-text">Studio Ops</span></span>
            </a>
            <button type="button" class="rounded p-1 text-white/70 hover:bg-white/10 hover:text-white lg:hidden" x-on:click="open = false" aria-label="Tutup menu">&#10005;</button>
        </div>

        <form method="GET" action="{{ route('contents.index') }}" role="search" class="shrink-0 px-3 pt-3">
            <label class="relative block">
                <span class="sr-only">Cari konten</span>
                <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-side-text" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input id="quick-search" type="search" name="q" placeholder="Cari konten..." autocomplete="off"
                       class="w-full rounded bg-side-hi py-2 pl-8 pr-12 text-[0.8125rem] text-white placeholder:text-side-text focus:outline-none focus:ring-2 focus:ring-accent">
                <kbd class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 rounded bg-side px-1.5 py-0.5 font-mono text-xs text-side-text">Ctrl K</kbd>
            </label>
        </form>

        <nav class="kdp-scroll flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @foreach ($menu as $group => $items)
                @php $visible = array_filter($items, fn ($item) => ! isset($item['can']) || $user->can($item['can'])); @endphp
                @if ($visible)
                    <div>
                        <p class="mb-1 px-3 text-xs font-semibold uppercase tracking-wide text-side-text">{{ $group }}</p>
                        <ul class="space-y-0.5">
                            @foreach ($visible as $item)
                                <li>
                                    <x-nav-link :route="$item['route']" :icon="$item['icon']" :match="$item['match'] ?? null" :badge="$item['badge'] ?? null">{{ $item['label'] }}</x-nav-link>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-side-hi p-3">
            <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-3 rounded-lg px-2 py-1">
                @csrf
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-accent font-display text-sm text-white" aria-hidden="true">{{ $initials }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-side-text">{{ $user->roles->pluck('name')->join(', ') }}</span>
                </span>
                <button type="submit" class="rounded p-1.5 text-white/70 hover:bg-white/10 hover:text-white" title="Keluar" aria-label="Keluar">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/></svg>
                </button>
            </form>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex min-h-16 items-center gap-3 border-b border-line bg-page/95 px-4 py-3 backdrop-blur sm:px-6">
            <button type="button" class="rounded-lg p-2 hover:bg-navy/5 lg:hidden" x-on:click="open = true" aria-label="Buka menu" aria-controls="sidebar" :aria-expanded="open.toString()">
                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate font-display text-2xl font-bold tracking-tight">{{ $title ?? '' }}</h1>
                @isset($subtitle)<p class="hidden truncate text-[0.8125rem] text-mute sm:block">{{ $subtitle }}</p>@endisset
            </div>
            @can('edit-content')
                <a href="{{ route('contents.index', ['buat' => 1]) }}" class="inline-flex items-center gap-2 rounded bg-primary px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-side-hi">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Buat Konten</span>
                </a>
            @endcan
        </header>

        <main class="mx-auto w-full max-w-[96rem] p-4 sm:p-6">
            @if (session('status'))
                <p role="status" class="mb-4 rounded-xl border border-teal/40 bg-teal/15 px-4 py-3 text-sm font-medium">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <ul role="alert" class="mb-4 list-inside list-disc rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>

<div x-data="{ message: '', kind: 'info', timer: null }"
     x-on:toast.window="message = $event.detail.message; kind = $event.detail.type || 'info'; clearTimeout(timer); timer = setTimeout(() => message = '', kind === 'error' ? 6000 : 3500)"
     x-show="message" x-cloak x-transition role="status" aria-live="polite"
     class="fixed bottom-4 right-4 z-50 flex max-w-sm items-start gap-3 rounded-xl px-4 py-3 text-sm font-medium shadow-lg"
     :class="kind === 'error' ? 'bg-red-600 text-white' : 'bg-side text-white'">
    <span class="flex-1" x-text="message"></span>
    <button type="button" class="text-white/70 hover:text-white" x-on:click="message = ''" aria-label="Tutup pesan">&#10005;</button>
</div>
</body>
</html>
