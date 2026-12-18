<div class="space-y-4">
    <div class="card grid gap-3 md:grid-cols-5">
        <input class="input" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari deskripsi, kode, atau judul" aria-label="Cari">
        <select class="input" wire:model.live="userId" aria-label="Pengguna">
            <option value="">Semua pengguna</option>
            @foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach
        </select>
        <select class="input" wire:model.live="group" aria-label="Jenis aktivitas">
            <option value="">Semua jenis</option>
            @foreach ($groups as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach
        </select>
        <input class="input" type="date" wire:model.live="from" aria-label="Dari tanggal">
        <input class="input" type="date" wire:model.live="to" aria-label="Sampai tanggal">
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2">Waktu (WIB)</th><th>Pengguna</th><th>Konten</th><th>Aksi</th><th>Deskripsi</th><th>Perubahan</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr class="border-t border-navy/10 align-top" wire:key="log-{{ $log->id }}">
                    <td class="py-2 whitespace-nowrap">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                    <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                    <td>@if ($log->content){{ $log->content->content_code }}@else - @endif</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ $log->description }}</td>
                    <td class="text-xs">
                        @if ($log->old_value || $log->new_value)
                            <span>{{ json_encode($log->old_value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }} &rarr; {{ json_encode($log->new_value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center">Tidak ada aktivitas yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $logs->links() }}
    </div>
</div>
