<x-guest-layout>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="block text-sm">Email
            <input class="input" type="email" name="email" value="{{ old('email', $email) }}" required>
        </label>
        <label class="block text-sm">Password baru
            <input class="input" type="password" name="password" required>
        </label>
        <label class="block text-sm">Ulangi password
            <input class="input" type="password" name="password_confirmation" required>
        </label>
        <button type="submit" class="btn w-full">Simpan password</button>
    </form>
</x-guest-layout>
