<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <title>Masuk | Kenapa Dipikir?</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-gradient-to-br from-cream to-white p-4 text-navy antialiased">
    <main class="w-full max-w-sm">
        <div class="mb-6 text-center">
            <img src="{{ asset('images/logo-login.png') }}" alt="Kenapa Dipikir" width="96" height="96" class="mx-auto mb-3 h-24 w-24">
            <h1 class="text-xl font-bold tracking-tight">Kenapa Dipikir? Studio</h1>
            <p class="text-sm text-navy/60">Ruang kerja produksi konten</p>
        </div>
        <div class="card shadow-lg">
            @if (session('status'))
                <p role="status" class="mb-3 rounded-lg border border-teal/40 bg-teal/15 px-3 py-2 text-sm">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <ul role="alert" class="mb-3 list-inside list-disc rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            {{ $slot }}
        </div>
    </main>
</body>
</html>
