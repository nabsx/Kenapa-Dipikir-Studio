<x-guest-layout>
    <form method="POST" action="{{ route('login') }}" class="space-y-3">
        @csrf
        <label class="block text-sm">Email
            <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label class="block text-sm">Password
            <input class="input" type="password" name="password" required>
        </label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Ingat saya</label>
        <button type="submit" class="btn w-full">Masuk</button>
        <a href="{{ route('password.request') }}" class="block text-center text-sm underline">Lupa password?</a>
    </form>
</x-guest-layout>
