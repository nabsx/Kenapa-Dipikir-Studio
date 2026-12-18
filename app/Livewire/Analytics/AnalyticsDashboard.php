<?php

namespace App\Livewire\Analytics;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\PublicationStatus;
use App\Models\Content;
use App\Models\ContentAnalytics;
use App\Models\Publication;
use App\Services\AnalyticsService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Analytics')]
class AnalyticsDashboard extends Component
{
    use WithPagination;

    #[Url]
    public string $platformFilter = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function updatedPlatformFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        Gate::authorize('manage-analytics');
        $this->editingId = null;
        $this->resetForm();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function editEntry(int $id): void
    {
        Gate::authorize('manage-analytics');
        $row = ContentAnalytics::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $row->id;
        $this->form = [
            'content_id' => (string) $row->content_id, 'platform' => $row->platform->value,
            'views' => (string) $row->views, 'likes' => (string) $row->likes, 'comments' => (string) $row->comments,
            'shares' => (string) $row->shares, 'subscribers_gained' => (string) $row->subscribers_gained,
            'recorded_at' => $row->recorded_at->format('Y-m-d'),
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

    public function saveEntry(): void
    {
        Gate::authorize('manage-analytics');
        $this->resetErrorBag('analytics');
        $int = ['required', 'integer', 'min:0', 'max:4000000000'];
        $data = $this->validate([
            'form.content_id' => ['required', 'integer'],
            'form.platform' => ['required', 'in:youtube_shorts,tiktok'],
            'form.views' => $int, 'form.likes' => $int, 'form.comments' => $int, 'form.shares' => $int, 'form.subscribers_gained' => $int,
            'form.recorded_at' => ['required', 'date_format:Y-m-d'],
        ])['form'];

        try {
            $service = app(AnalyticsService::class);

            if ($this->editingId) {
                $service->update(ContentAnalytics::findOrFail($this->editingId), $data, auth()->user());
            } else {
                $service->record($data, auth()->user());
            }
        } catch (DomainException $e) {
            $this->addError('analytics', $e->getMessage());

            return;
        }

        $this->cancelForm();
        $this->dispatch('toast', message: 'Analytics disimpan.');
    }

    public function deleteEntry(int $id): void
    {
        Gate::authorize('manage-analytics');

        try {
            app(AnalyticsService::class)->delete(ContentAnalytics::findOrFail($id), auth()->user());
            $this->dispatch('toast', message: 'Catatan dihapus.');
        } catch (DomainException $e) {
            $this->dispatch('toast', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $platform = Platform::tryFrom($this->platformFilter);
        $platform = $platform && in_array($platform, Publication::PLATFORMS, true) ? $platform : null;
        $contentId = (int) ($this->form['content_id'] ?? 0);

        return view('livewire.analytics.analytics-dashboard', [
            'summary' => app(AnalyticsService::class)->summary($platform),
            'history' => ContentAnalytics::with(['content', 'recorder'])->whereHas('content')
                ->when($platform, fn ($q) => $q->where('platform', $platform->value))
                ->orderByDesc('recorded_at')->orderByDesc('id')->paginate(15),
            'platforms' => Publication::PLATFORMS,
            'canManage' => Gate::allows('manage-analytics'),
            'contents' => $this->showForm ? Content::where('status', ContentStatus::Published->value)->orderBy('title')->limit(300)->get(['id', 'content_code', 'title']) : collect(),
            'publishedPlatforms' => $contentId
                ? Publication::where('content_id', $contentId)->where('publication_status', PublicationStatus::Published->value)->pluck('platform')->map(fn ($p) => $p->value)->all()
                : [],
            'today' => now('Asia/Jakarta')->format('Y-m-d'),
        ]);
    }

    private function resetForm(): void
    {
        $this->form = [
            'content_id' => '', 'platform' => Platform::YoutubeShorts->value,
            'views' => '0', 'likes' => '0', 'comments' => '0', 'shares' => '0', 'subscribers_gained' => '0',
            'recorded_at' => now('Asia/Jakarta')->format('Y-m-d'),
        ];
    }
}
