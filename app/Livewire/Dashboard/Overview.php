<?php

namespace App\Livewire\Dashboard;

use App\Enums\ContentStatus;
use App\Enums\ScriptStatus;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentIdea;
use App\Models\Script;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Overview extends Component
{
    public function render(): View
    {
        $byStatus = Content::query()->toBase()->whereNull('deleted_at')
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (ContentStatus ...$statuses) => collect($statuses)->sum(fn ($s) => (int) $byStatus->get($s->value, 0));

        return view('livewire.dashboard.overview', [
            'stats' => [
                'Ide konten' => ContentIdea::count(),
                'Total video' => (int) $byStatus->sum(),
                'Published' => $count(ContentStatus::Published),
                'Draft naskah' => Script::where('status', ScriptStatus::Draft)->whereHas('content')->count(),
                'Dalam produksi' => $count(ContentStatus::PreProduction, ContentStatus::InProduction, ContentStatus::Rendering),
                'Menunggu QC' => $count(ContentStatus::ReadyForQc),
                'Menunggu approval' => $count(ContentStatus::ReadyForApproval),
            ],
            'overview' => collect(ContentStatus::cases())->map(fn ($s) => ['label' => $s->label(), 'total' => $count($s)]),
            'max' => max(1, (int) $byStatus->max()),
            'activities' => ActivityLog::with('user')->latest('created_at')->orderByDesc('id')->limit(10)->get(),
        ]);
    }
}
