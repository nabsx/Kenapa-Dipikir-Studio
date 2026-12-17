<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="card"><p class="text-sm">{{ $label }}</p><p class="text-3xl font-bold">{{ $value }}</p></div>
        @endforeach
    </div>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card space-y-2">
            <h2 class="font-semibold">Production Overview</h2>
            @foreach ($overview as $row)
                <div class="flex items-center gap-2 text-sm">
                    <span class="w-36 shrink-0">{{ $row['label'] }}</span>
                    <div class="h-3 flex-1 rounded bg-cream"><div class="h-3 rounded bg-teal" style="width: {{ $row['total'] / $max * 100 }}%"></div></div>
                    <span class="w-8 text-right">{{ $row['total'] }}</span>
                </div>
            @endforeach
        </section>
        <section class="card">
            <h2 class="font-semibold">Recent Activities</h2>
            <ul class="divide-y divide-navy/10 text-sm">
                @forelse ($activities as $log)
                    <li class="py-2">{{ $log->description }} · {{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->timezone('Asia/Jakarta')->format('d M H:i') }}</li>
                @empty
                    <li class="py-4 text-center">Belum ada aktivitas.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
