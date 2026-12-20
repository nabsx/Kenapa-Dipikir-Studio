<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Studio' }} | Kenapa Dipikir?</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-cream text-navy antialiased">
<div x-data="{ open: false }" class="min-h-screen lg:flex">
    <aside class="bg-navy p-4 text-white lg:w-60 lg:shrink-0">
        <div class="flex items-center justify-between">
            <span class="text-lg font-bold">Kenapa Dipikir<span class="text-curiosity">?</span></span>
            <button type="button" class="lg:hidden" x-on:click="open = !open" aria-label="Buka menu">&#9776;</button>
        </div>
        <nav class="mt-4 space-y-1 lg:block" :class="open ? 'block' : 'hidden'">
            <x-nav-link route="dashboard" icon="dashboard">Dashboard</x-nav-link>
            @can('edit-content')
                <x-nav-link route="ideas" icon="ideas">Idea Bank</x-nav-link>
            @endcan
            <x-nav-link route="contents.index" icon="contents" match="contents.*">All Contents</x-nav-link>
            <x-nav-link route="scripts.index" icon="scripts">Scripts</x-nav-link>
            <x-nav-link route="storyboards.index" icon="storyboards">Storyboards</x-nav-link>
            @can('edit-content')
                <x-nav-link route="prompts" icon="prompts">Prompt Library</x-nav-link>
            @endcan
            <x-nav-link route="brand.index" icon="brand">Brand Assets</x-nav-link>
            <x-nav-link route="assets.index" icon="assets">Asset Manager</x-nav-link>
            <x-nav-link route="production" icon="production">Production Board</x-nav-link>
            <x-nav-link route="quality.index" icon="quality">Quality Control</x-nav-link>
            <x-nav-link route="approvals.index" icon="approval" match="approvals.*">Approval Center</x-nav-link>
            <x-nav-link route="publishing.index" icon="publishing">Publishing Calendar</x-nav-link>
            <x-nav-link route="analytics.index" icon="analytics">Analytics</x-nav-link>
            @can('view-activity-log')
                <x-nav-link route="activity-log.index" icon="activity">Activity Log</x-nav-link>
            @endcan
            @can('manage-settings')
                <p class="flex items-center gap-2 px-3 pt-4 text-xs uppercase text-white/60"><x-icon name="settings" class="h-4 w-4" /> Settings</p>
                <x-nav-link route="settings.users" icon="users">Pengguna</x-nav-link>
                <x-nav-link route="settings.categories" icon="tag">Kategori</x-nav-link>
                <x-nav-link route="settings.qc-checklist" icon="checklist">Checklist QC</x-nav-link>
            @endcan
        </nav>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="flex items-center justify-between border-b border-navy/10 bg-white px-6 py-3">
            <h1 class="font-semibold">{{ $title ?? '' }}</h1>
            <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-4">
                @csrf
                <span class="text-sm">{{ auth()->user()->name }}</span>
                <button type="submit" class="text-sm underline">Keluar</button>
            </form>
        </header>
        <main class="p-6">
            @if (session('status'))
                <p role="status" class="mb-4 rounded-lg bg-teal px-4 py-3 font-medium">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <ul role="alert" class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>

<div x-data="{ message: '', timer: null }"
     x-on:toast.window="message = $event.detail.message; clearTimeout(timer); timer = setTimeout(() => message = '', 3000)"
     x-show="message" x-cloak role="status"
     class="fixed bottom-4 right-4 rounded-lg bg-teal px-4 py-3 font-medium text-navy shadow-lg"
     x-text="message"></div>
<style>[x-cloak] { display: none !important; }</style>
</body>
</html>
