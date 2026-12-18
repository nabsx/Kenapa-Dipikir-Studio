<?php

namespace App\Livewire\ActivityLog;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Activity Log')]
class ActivityLogIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $userId = '';

    #[Url]
    public string $group = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        Gate::authorize('view-activity-log');
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'userId', 'group', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        Gate::authorize('view-activity-log');
        $groups = ActivityLog::query()->distinct()->pluck('action')->map(fn ($a) => explode('.', $a)[0])->unique()->sort()->values();
        $term = trim($this->search);
        $like = '%'.addcslashes($term, '%_\\').'%';

        $logs = ActivityLog::with(['user', 'content'])
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('description', 'like', $like)
                ->orWhereHas('content', fn ($c) => $c->where('content_code', 'like', $like)->orWhere('title', 'like', $like))))
            ->when(ctype_digit($this->userId) && $this->userId !== '', fn ($q) => $q->where('user_id', (int) $this->userId))
            ->when($groups->contains($this->group), fn ($q) => $q->where('action', 'like', $this->group.'.%'))
            ->when($this->day($this->from), fn ($q, $d) => $q->where('created_at', '>=', $d->copy()->startOfDay()->utc()))
            ->when($this->day($this->to), fn ($q, $d) => $q->where('created_at', '<=', $d->copy()->endOfDay()->utc()))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25);

        return view('livewire.activity-log.activity-log-index', [
            'logs' => $logs, 'groups' => $groups, 'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function day(string $value): ?Carbon
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            ? Carbon::createFromFormat('!Y-m-d', $value, 'Asia/Jakarta')
            : null;
    }
}
