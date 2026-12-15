<x-guest-layout>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
        @csrf
        <label class="block text-sm">Email
            <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <button type="submit" class="btn w-full">Kirim tautan reset</button>
        <a href="{{ route('login') }}" class="block text-center text-sm underline">Kembali</a>
    </form>
</x-guest-layout>
