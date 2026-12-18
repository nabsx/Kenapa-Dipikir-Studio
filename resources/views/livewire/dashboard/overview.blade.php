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
        <section class="card">
            <h2 class="font-semibold">Upcoming Publishing</h2>
            <ul class="divide-y divide-navy/10 text-sm">
                @forelse ($upcoming as $item)
                    <li class="py-2" wire:key="up-{{ $item->id }}">
                        {{ $item->scheduled_at->timezone('Asia/Jakarta')->format('d M H:i') }} WIB · {{ $item->content->content_code }} {{ $item->content->title }} · {{ $item->platform->label() }}
                    </li>
                @empty
                    <li class="py-4 text-center">Belum ada jadwal publikasi.</li>
                @endforelse
            </ul>
        </section>
        <section class="card">
            <h2 class="font-semibold">Performance Overview</h2>
            @if ($performance['videos'] === 0)
                <p class="py-4 text-center text-sm">Belum ada data analytics.</p>
            @else
                <p class="text-sm">{{ $performance['videos'] }} video dengan data</p>
                <p class="text-2xl font-bold">{{ number_format($performance['views'], 0, ',', '.') }} <span class="text-sm font-normal">views</span></p>
                <p class="text-sm">Engagement {{ number_format($performance['engagement'], 0, ',', '.') }}</p>
                <p class="mt-2 text-sm">Terbaik: {{ $performance['best']['content']->title }} ({{ number_format($performance['best']['views'], 0, ',', '.') }} views)</p>
            @endif
        </section>
    </div>
</div>
