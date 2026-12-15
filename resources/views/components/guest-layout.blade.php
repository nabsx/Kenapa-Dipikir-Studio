<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Kenapa Dipikir?</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-cream p-4 text-navy">
    <main class="card w-full max-w-sm">
        <h1 class="mb-4 text-xl font-bold">Kenapa Dipikir? Studio</h1>
        @if (session('status'))
            <p class="mb-3 rounded-lg bg-teal px-3 py-2 text-sm">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="mb-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
