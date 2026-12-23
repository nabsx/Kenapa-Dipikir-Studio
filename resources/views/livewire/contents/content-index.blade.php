@php
    $badge = [
        'planning' => 'bg-soft-2 text-mute',
        'script_approved' => 'bg-sky-100 text-sky-800',
        'pre_production' => 'bg-indigo-100 text-indigo-800',
        'in_production' => 'bg-warn-bg text-warn-text',
        'rendering' => 'bg-orange-100 text-orange-800',
        'revision' => 'bg-red-100 text-red-700',
        'ready_for_qc' => 'bg-orange-50 text-orange-900',
        'ready_for_approval' => 'bg-pink-100 text-pink-800',
        'approved' => 'bg-side-hi text-white',
        'published' => 'bg-ok-bg text-ok',
    ];
@endphp
<div class="space-y-4">
    <section aria-label="Daftar semua konten" class="overflow-hidden rounded-xl border border-line bg-white">
        <div class="space-y-3 border-b border-line p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1" role="group" aria-label="Filter status konten">
                    <button type="button" wire:click="$set('filterStatus', '')"
                            @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition-colors', 'bg-primary text-white' => $filterStatus === '', 'bg-soft text-mute hover:text-navy' => $filterStatus !== ''])>
                        Semua <span class="font-mono tabular-nums opacity-80">{{ $allCount }}</span>
                    </button>
                    @foreach ($statuses as $status)
                        @php $n = (int) $statusCounts->get($status->value, 0); @endphp
                        @if ($n > 0 || $filterStatus === $status->value)
                            <button type="button" wire:key="chip-{{ $status->value }}" wire:click="$set('filterStatus', '{{ $status->value }}')"
                                    @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition-colors', 'bg-primary text-white' => $filterStatus === $status->value, 'bg-soft text-mute hover:text-navy' => $filterStatus !== $status->value])>
                                {{ $status->label() }} <span class="font-mono tabular-nums opacity-80">{{ $n }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
                @can('edit-content')
                    <button type="button" class="btn !px-3 !py-1.5 text-xs" wire:click="create">+ Konten baru</button>
                @endcan
            </div>

            <div class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
                <div class="relative md:col-span-8">
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-mute" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input type="search" class="input !mt-0 !pl-9 text-sm" wire:model.live.debounce.400ms="search" placeholder="Cari judul atau kode (misal: KDP-2026-0014)..." aria-label="Cari judul atau kode konten">
                </div>
                <div class="md:col-span-4">
                    <select class="input !mt-0 text-sm" wire:model.live="filterCategory" aria-label="Filter kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-line bg-soft">
                        <th scope="col" class="px-4 py-2">Kode</th>
                        <th scope="col" class="px-3 py-2">Judul</th>
                        <th scope="col" class="px-3 py-2">Kategori</th>
                        <th scope="col" class="px-3 py-2">Status</th>
                        <th scope="col" class="px-3 py-2">Prioritas</th>
                        <th scope="col" class="px-3 py-2">Deadline</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                @forelse ($contents as $content)
                    @php $overdue = $content->deadline_at && $content->deadline_at->isPast() && $content->status !== \App\Enums\ContentStatus::Published; @endphp
                    <tr wire:key="content-{{ $content->id }}" class="transition-colors hover:bg-soft">
                        <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs text-mute">{{ $content->content_code }}</td>
                        <td class="px-3 py-2.5"><a class="font-semibold hover:underline" href="{{ route('contents.show', $content) }}">{{ $content->title }}</a></td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-[0.8125rem] text-mute">{{ $content->category->name }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge[$content->status->value] ?? 'bg-soft-2 text-mute' }}">{{ $content->status->label() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-[0.8125rem]">
                            @if ($content->priority === \App\Enums\Priority::High)
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-700"><span class="h-1.5 w-1.5 rounded-full bg-red-600" aria-hidden="true"></span>{{ $content->priority->label() }}</span>
                            @else
                                <span class="text-mute">{{ $content->priority->label() }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs {{ $overdue ? 'font-semibold text-red-700' : 'text-mute' }}">{{ $content->deadline_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }}{{ $overdue ? ' (lewat)' : '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center">
                            <p class="font-semibold">Tidak ada konten yang cocok</p>
                            <p class="text-[0.8125rem] text-mute">Coba ubah kata kunci pencarian atau reset filter kategori dan status.</p>
                            @if ($search !== '' || $filterCategory !== '' || $filterStatus !== '')
                                <button type="button" class="mt-3 rounded bg-soft px-4 py-2 text-xs font-medium text-primary hover:bg-soft-2" wire:click="resetFilters">Reset Filter</button>
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-line px-4 py-3">
            <span class="text-[0.8125rem] tabular-nums text-mute">
                @if ($contents->total() > 0) Menampilkan {{ $contents->firstItem() }}–{{ $contents->lastItem() }} dari {{ $contents->total() }} konten @else Tidak ada konten @endif
            </span>
            @if ($contents->hasPages())<div class="text-sm">{{ $contents->links() }}</div>@endif
        </footer>
    </section>

    @if ($showForm)
        <x-modal title="Konten baru">
            <form wire:submit="save" class="space-y-3">
                @include('livewire.contents.fields')
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
            </form>
        </x-modal>
    @endif
</div>
