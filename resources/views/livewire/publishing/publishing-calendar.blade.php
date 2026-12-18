<div class="space-y-4">
    <div class="card flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <button type="button" class="btn" wire:click="$set('mode', 'calendar')" @class(['opacity-60' => $mode !== 'calendar'])>Kalender</button>
            <button type="button" class="btn" wire:click="$set('mode', 'list')" @class(['opacity-60' => $mode !== 'list'])>Daftar</button>
        </div>
        @if ($mode === 'calendar')
            <div class="flex items-center gap-2">
                <button type="button" class="underline" wire:click="shiftMonth(-1)" aria-label="Bulan sebelumnya">&laquo;</button>
                <strong class="min-w-36 text-center">{{ $monthLabel }}</strong>
                <button type="button" class="underline" wire:click="shiftMonth(1)" aria-label="Bulan berikutnya">&raquo;</button>
                <button type="button" class="ml-2 underline" wire:click="goToday">Hari ini</button>
            </div>
        @else
            <select class="input max-w-48" wire:model.live="filterStatus" aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
            </select>
        @endif
        @if ($canManage)
            <button type="button" class="btn" wire:click="openCreate()">Tambah publikasi</button>
        @endif
    </div>
    <p class="text-sm">Publikasi dilakukan manual di YouTube Shorts atau TikTok. Halaman ini hanya mencatat jadwal, status, dan URL hasilnya. Jam ditampilkan dalam WIB.</p>

    @if ($mode === 'calendar')
        <div class="card overflow-x-auto p-2">
            <table class="w-full min-w-[42rem] table-fixed border-collapse text-sm">
                <thead><tr>@foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $name)<th class="p-1 text-left font-medium">{{ $name }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach ($weeks as $week)
                    <tr wire:key="week-{{ $week[0]['key'] }}">
                        @foreach ($week as $cell)
                            <td wire:key="day-{{ $cell['key'] }}" @class(['h-28 border border-navy/10 p-1 align-top', 'bg-navy/5' => ! $cell['inMonth'], 'ring-2 ring-curiosity' => $cell['key'] === $today])>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs">{{ $cell['day'] }}</span>
                                    @if ($canManage)<button type="button" class="text-xs underline" wire:click="openCreate('{{ $cell['key'] }}')" aria-label="Tambah publikasi {{ $cell['key'] }}">+</button>@endif
                                </div>
                                @foreach ($cell['items']->take(3) as $item)
                                    <button type="button" wire:key="it-{{ $item->id }}" wire:click="editPublication({{ $item->id }})" @disabled(! $canManage)
                                        @class(['mt-1 block w-full truncate rounded px-1 text-left text-xs',
                                            'bg-teal' => $item->publication_status === \App\Enums\PublicationStatus::Published,
                                            'bg-curiosity' => $item->publication_status === \App\Enums\PublicationStatus::Scheduled,
                                            'bg-red-200' => $item->publication_status === \App\Enums\PublicationStatus::Failed,
                                            'bg-navy/10 line-through' => $item->publication_status === \App\Enums\PublicationStatus::Cancelled,
                                            'bg-cream' => $item->publication_status === \App\Enums\PublicationStatus::Draft])
                                        title="{{ $item->content->title }} · {{ $item->platform->label() }} · {{ $item->publication_status->label() }}">
                                        {{ $item->effectiveAt()?->timezone('Asia/Jakarta')->format('H:i') }} {{ $item->content->content_code }}
                                    </button>
                                @endforeach
                                @if ($cell['items']->count() > 3)<p class="mt-1 text-xs">+{{ $cell['items']->count() - 3 }} lagi (lihat Daftar)</p>@endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="mt-2 text-xs">Warna: hijau = Published, kuning = Scheduled, merah = Failed, abu-abu = Draft/Cancelled.</p>
        </div>

        @if ($unscheduled->isNotEmpty())
            <div class="card space-y-2">
                <h2 class="font-semibold">Draft belum dijadwalkan</h2>
                <ul class="space-y-1 text-sm">
                    @foreach ($unscheduled as $item)
                        <li wire:key="un-{{ $item->id }}">{{ $item->content->content_code }} · {{ $item->content->title }} · {{ $item->platform->label() }}
                            @if ($canManage)<button type="button" class="ml-2 underline" wire:click="editPublication({{ $item->id }})">Ubah</button>@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr><th class="py-2">Konten</th><th>Platform</th><th>Status</th><th>Jadwal (WIB)</th><th>Terbit (WIB)</th><th>URL</th><th></th></tr></thead>
                <tbody>
                @forelse ($publications as $item)
                    <tr class="border-t border-navy/10" wire:key="pub-{{ $item->id }}">
                        <td class="py-2"><a class="underline" href="{{ route('contents.show', $item->content) }}">{{ $item->content->content_code }}</a> {{ $item->content->title }}</td>
                        <td>{{ $item->platform->label() }}</td>
                        <td>{{ $item->publication_status->label() }}</td>
                        <td>{{ $item->scheduled_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }}</td>
                        <td>{{ $item->published_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }}</td>
                        <td>@if ($item->platform_video_url)<a class="underline" href="{{ $item->platform_video_url }}" target="_blank" rel="noopener noreferrer">Buka</a>@else - @endif</td>
                        <td class="text-right">@if ($canManage)<button type="button" class="underline" wire:click="editPublication({{ $item->id }})">Ubah</button>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-6 text-center">Belum ada publikasi.</td></tr>
                @endforelse
                </tbody>
            </table>
            {{ $publications->links() }}
        </div>
    @endif

    @if ($showForm)
        <x-modal title="{{ $editingId ? 'Ubah publikasi' : 'Publikasi baru' }}">
            <form wire:submit="savePublication" class="space-y-3">
                @error('publication') <p role="alert" class="rounded-lg bg-red-100 px-3 py-2 text-sm text-red-800">{{ $message }}</p> @enderror
                @if ($locked)<p class="text-sm">Sudah Published: hanya URL, caption, dan hashtags yang bisa diubah.</p>@endif

                <x-field label="Konten (hanya yang sudah Approved)" name="form.content_id">
                    <select class="input" wire:model="form.content_id" @disabled($editingId)>
                        <option value="">Pilih konten</option>
                        @foreach ($contents as $content)<option value="{{ $content->id }}">{{ $content->content_code }} · {{ $content->title }}</option>@endforeach
                    </select>
                </x-field>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field label="Platform" name="form.platform">
                        <select class="input" wire:model="form.platform" @disabled($editingId)>
                            @foreach ($platforms as $platform)<option value="{{ $platform->value }}">{{ $platform->label() }}</option>@endforeach
                        </select>
                    </x-field>
                    <x-field label="Status" name="form.status">
                        <select class="input" wire:model="form.status" @disabled($locked)>
                            @foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
                        </select>
                    </x-field>
                    <x-field label="Jadwal (WIB)" name="form.scheduled_at">
                        <input class="input" type="datetime-local" wire:model="form.scheduled_at" @disabled($locked)>
                    </x-field>
                    <x-field label="Waktu terbit (WIB, wajib bila Published)" name="form.published_at">
                        <input class="input" type="datetime-local" wire:model="form.published_at" @disabled($locked)>
                    </x-field>
                </div>
                <x-field label="URL hasil publikasi (wajib bila Published)" name="form.url">
                    <input class="input" type="url" maxlength="500" placeholder="https://" wire:model="form.url">
                </x-field>
                <x-field label="Caption" name="form.caption"><textarea class="input" rows="3" maxlength="5000" wire:model="form.caption"></textarea></x-field>
                <x-field label="Hashtags" name="form.hashtags"><input class="input" type="text" maxlength="500" wire:model="form.hashtags"></x-field>
                <div class="flex gap-3">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="savePublication">Simpan</button>
                    <button type="button" class="underline" wire:click="cancelForm">Batal</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
