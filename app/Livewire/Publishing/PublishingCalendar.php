<?php

namespace App\Livewire\Publishing;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\PublicationStatus;
use App\Models\Content;
use App\Models\Publication;
use App\Services\PublicationService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Publishing Calendar')]
class PublishingCalendar extends Component
{
    use WithPagination;

    private const TZ = 'Asia/Jakarta';

    private const FORMAT = 'Y-m-d\TH:i';

    #[Url]
    public string $month = '';

    #[Url]
    public string $mode = 'calendar';

    #[Url]
    public string $filterStatus = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    /** @param -1|1 $delta */
    public function shiftMonth(int $delta): void
    {
        $this->month = $this->monthStart()->addMonthsNoOverflow($delta < 0 ? -1 : 1)->format('Y-m');
    }

    public function goToday(): void
    {
        $this->month = now(self::TZ)->format('Y-m');
    }

    public function openCreate(?string $day = null): void
    {
        Gate::authorize('manage-publishing');
        $this->resetForm();
        $this->editingId = null;

        if ($day !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
            $this->form['scheduled_at'] = $day.'T09:00';
            $this->form['status'] = PublicationStatus::Scheduled->value;
        }

        $this->showForm = true;
    }

    public function editPublication(int $id): void
    {
        Gate::authorize('manage-publishing');
        $p = Publication::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $p->id;
        $this->form = [
            'content_id' => (string) $p->content_id,
            'platform' => $p->platform->value,
            'status' => $p->publication_status->value,
            'scheduled_at' => $p->scheduled_at?->timezone(self::TZ)->format(self::FORMAT) ?? '',
            'published_at' => $p->published_at?->timezone(self::TZ)->format(self::FORMAT) ?? '',
            'url' => (string) $p->platform_video_url,
            'caption' => (string) $p->caption,
            'hashtags' => (string) $p->hashtags,
        ];
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetForm();
        $this->resetValidation();
    }

    public function savePublication(): void
    {
        Gate::authorize('manage-publishing');
        $this->resetErrorBag('publication');
        $this->validate([
            'form.content_id' => ['required', 'integer'],
            'form.platform' => ['required', Rule::in(array_map(fn ($p) => $p->value, Publication::PLATFORMS))],
            'form.status' => ['required', Rule::enum(PublicationStatus::class)],
            'form.scheduled_at' => ['nullable', 'date_format:'.self::FORMAT],
            'form.published_at' => ['nullable', 'date_format:'.self::FORMAT],
            'form.url' => ['nullable', 'string', 'max:500'],
            'form.caption' => ['nullable', 'string', 'max:5000'],
            'form.hashtags' => ['nullable', 'string', 'max:500'],
        ]);

        $data = [
            'platform' => $this->form['platform'],
            'status' => PublicationStatus::from($this->form['status']),
            'scheduled_at' => $this->parse($this->form['scheduled_at'] ?? null),
            'published_at' => $this->parse($this->form['published_at'] ?? null),
            'platform_video_url' => $this->form['url'] ?? null,
            'caption' => $this->form['caption'] ?? null,
            'hashtags' => $this->form['hashtags'] ?? null,
        ];

        try {
            $service = app(PublicationService::class);

            if ($this->editingId) {
                $service->update(Publication::findOrFail($this->editingId), $data, auth()->user());
            } else {
                $service->create(Content::findOrFail((int) $this->form['content_id']), $data, auth()->user());
            }
        } catch (DomainException $e) {
            $this->addError('publication', $e->getMessage());

            return;
        }

        $this->cancelForm();
        $this->dispatch('toast', message: 'Publikasi disimpan.');
    }

    public function render(): View
    {
        $mode = $this->mode === 'list' ? 'list' : 'calendar';
        $start = $this->monthStart();
        $data = ['mode' => $mode, 'monthLabel' => $start->copy()->locale('id')->translatedFormat('F Y')];

        if ($mode === 'list') {
            $data['publications'] = Publication::with('content')->whereHas('content')
                ->when(PublicationStatus::tryFrom($this->filterStatus), fn ($q, $s) => $q->where('publication_status', $s->value))
                ->orderByDesc('scheduled_at')->orderByDesc('id')->paginate(15);
        } else {
            $data['weeks'] = $this->weeks($start);
            $data['unscheduled'] = Publication::with('content')->whereHas('content')->whereNull('scheduled_at')->whereNull('published_at')
                ->where('publication_status', PublicationStatus::Draft->value)->orderBy('id')->limit(20)->get();
        }

        return view('livewire.publishing.publishing-calendar', $data + [
            'statuses' => PublicationStatus::cases(),
            'platforms' => Publication::PLATFORMS,
            'canManage' => Gate::allows('manage-publishing'),
            'contents' => $this->showForm
                ? Content::whereIn('status', [ContentStatus::Approved->value, ContentStatus::Published->value])->orderBy('title')->limit(300)->get(['id', 'content_code', 'title'])
                : collect(),
            // Publikasi yang sudah terbit: hanya URL, caption, dan hashtags yang bisa diubah.
            'locked' => $this->editingId !== null
                && Publication::find($this->editingId)?->publication_status === PublicationStatus::Published,
            'today' => now(self::TZ)->format('Y-m-d'),
        ]);
    }

    private function weeks(Carbon $start): array
    {
        $gridStart = $start->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $start->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $from = $gridStart->copy()->utc();
        $to = $gridEnd->copy()->utc();

        $byDay = Publication::with('content')->whereHas('content')
            ->where(fn ($q) => $q->whereBetween('scheduled_at', [$from, $to])->orWhereBetween('published_at', [$from, $to]))
            ->orderBy('scheduled_at')->orderBy('id')->get()
            ->groupBy(fn (Publication $p) => $p->effectiveAt()?->copy()->timezone(self::TZ)->format('Y-m-d'));

        $weeks = [];

        for ($day = $gridStart->copy(); $day <= $gridEnd; $day->addDay()) {
            $key = $day->format('Y-m-d');
            $weeks[intdiv((int) $gridStart->diffInDays($day), 7)][] = [
                'key' => $key,
                'day' => $day->day,
                'inMonth' => $day->month === $start->month,
                'items' => $byDay->get($key, collect()),
            ];
        }

        return $weeks;
    }

    private function monthStart(): Carbon
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)) {
            return now(self::TZ)->startOfMonth();
        }

        return Carbon::createFromFormat('!Y-m', $this->month, self::TZ);
    }

    private function parse(?string $value): ?Carbon
    {
        return $value ? Carbon::createFromFormat(self::FORMAT, $value, self::TZ)->utc() : null;
    }

    private function resetForm(): void
    {
        $this->form = [
            'content_id' => '', 'platform' => Platform::YoutubeShorts->value, 'status' => PublicationStatus::Draft->value,
            'scheduled_at' => '', 'published_at' => '', 'url' => '', 'caption' => '', 'hashtags' => '',
        ];
    }
}
