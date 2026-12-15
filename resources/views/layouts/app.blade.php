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
            <x-nav-link route="dashboard">Dashboard</x-nav-link>
            @can('manage-settings')
                <p class="px-3 pt-4 text-xs uppercase text-white/60">Settings</p>
                <x-nav-link route="settings.users">Pengguna</x-nav-link>
                <x-nav-link route="settings.categories">Kategori</x-nav-link>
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
        <main class="p-6">{{ $slot }}</main>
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
