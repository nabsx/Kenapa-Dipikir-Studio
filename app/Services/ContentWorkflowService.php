<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Enums\ScriptStatus;
use App\Enums\QcResult;
use App\Models\Content;
use App\Models\QcReview;
use App\Models\User;
use App\Support\Reorder;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya tempat status konten diubah.
 * Transisi QC dan approval (aturan 'system') hanya boleh lewat QcService dan ApprovalService,
 * yang memeriksa checklist, peran, dan catatan. Konten menjadi Published lewat PublicationService.
 */
class ContentWorkflowService
{
    /**
     * Peran yang boleh: 'owner' = Owner saja, 'staff' = Owner atau Editor,
     * 'system' = tidak bisa dipindah manual (hanya lewat QcService/ApprovalService).
     */
    private const MAP = [
        'planning' => ['script_approved' => 'owner'],
        'script_approved' => ['pre_production' => 'staff'],
        'pre_production' => ['in_production' => 'staff'],
        'in_production' => ['rendering' => 'staff'],
        'rendering' => ['ready_for_qc' => 'staff', 'in_production' => 'staff'],
        'revision' => ['in_production' => 'staff', 'rendering' => 'staff'],
        'ready_for_qc' => ['rendering' => 'owner', 'ready_for_approval' => 'system', 'revision' => 'system'],
        'ready_for_approval' => ['approved' => 'system', 'revision' => 'system', 'ready_for_qc' => 'system'],
        'approved' => ['ready_for_approval' => 'system', 'ready_for_qc' => 'system', 'published' => 'system'],
    ];

    public function __construct(private ActivityLogger $logger) {}

    public function scriptApproved(Content $content): void
    {
        if ($content->status !== ContentStatus::Planning
            || ! $content->scripts()->where('status', ScriptStatus::Approved)->exists()) {
            return;
        }

        $content->update(['status' => ContentStatus::ScriptApproved]);
        $this->logger->log('content.status_changed', "{$content->content_code} menjadi Script Approved", $content, $content,
            ['status' => ContentStatus::Planning->value], ['status' => ContentStatus::ScriptApproved->value]);
    }

    /** @return list<ContentStatus> */
    public function allowedTargets(ContentStatus $from, User $user): array
    {
        $targets = [];

        foreach (self::MAP[$from->value] ?? [] as $to => $who) {
            if ($this->permitted($who, $user)) {
                $targets[] = ContentStatus::from($to);
            }
        }

        return $targets;
    }

    public function move(Content $content, ContentStatus $to, User $user): void
    {
        DB::transaction(function () use ($content, $to, $user) {
            $locked = Content::whereKey($content->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if ($from === $to) {
                return;
            }

            $rule = self::MAP[$from->value][$to->value] ?? null;

            if ($rule === null) {
                throw new DomainException("Konten tidak bisa dipindah dari {$from->label()} ke {$to->label()}.");
            }

            if ($rule === 'system') {
                throw new DomainException('Tahap ini hanya bisa dicapai lewat halaman Quality Control atau Approval Center.');
            }

            if (! $this->permitted($rule, $user)) {
                throw new DomainException('Anda tidak berwenang memindahkan konten ke tahap ini.');
            }

            // Ditarik kembali ke Rendering: QC yang sedang berjalan tidak berlaku lagi.
            if ($from === ContentStatus::ReadyForQc && $to === ContentStatus::Rendering) {
                QcReview::where('content_id', $locked->id)->where('result', QcResult::Pending->value)
                    ->whereNull('invalidated_at')->update(['invalidated_at' => now()]);
            }

            $this->apply($locked, $from, $to);
        });
    }

    /**
     * Dipakai QcService, ApprovalService, dan AssetStorageService. Pemanggil WAJIB sudah membuka transaksi,
     * mengunci baris konten, dan memeriksa peran serta syarat bisnisnya sendiri.
     */
    public function moveBySystem(Content $locked, ContentStatus $to): void
    {
        $from = $locked->status;
        $rule = self::MAP[$from->value][$to->value] ?? null;

        if ($rule !== 'system') {
            throw new DomainException("Konten tidak bisa dipindah dari {$from->label()} ke {$to->label()}.");
        }

        $this->apply($locked, $from, $to);
    }

    private function apply(Content $locked, ContentStatus $from, ContentStatus $to): void
    {
        $this->assertRequirements($locked, $to);

        $position = (int) Content::where('status', $to->value)->max('board_position') + 1;
        $locked->forceFill(['status' => $to, 'board_position' => $position])->save();
        $this->logger->log('content.status_changed', "{$locked->content_code}: {$from->label()} ke {$to->label()}",
            $locked, $locked, ['status' => $from->value], ['status' => $to->value]);
    }

    /** Memindahkan kartu ke kolom dan posisi tertentu (indeks mulai 0), dipakai Production Board. */
    public function place(Content $content, ContentStatus $column, int $position, User $user): void
    {
        if (! $user->hasRole(RoleName::Owner, RoleName::Editor)) {
            throw new DomainException('Anda tidak berwenang mengubah Production Board.');
        }

        DB::transaction(function () use ($content, $column, $position, $user) {
            $locked = Content::whereKey($content->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== $column) {
                $this->move($locked, $column, $user);
            }

            $rows = Content::where('status', $column->value)->orderBy('board_position')->orderBy('id')
                ->pluck('board_position', 'id')->all();
            $ids = array_map('intval', array_keys($rows));

            foreach (Reorder::place($ids, $locked->id, $position) as $index => $id) {
                if ((int) ($rows[$id] ?? -1) !== $index + 1) {
                    Content::whereKey($id)->update(['board_position' => $index + 1]);
                }
            }
        });
    }

    private function permitted(string $who, User $user): bool
    {
        return match ($who) {
            'owner' => $user->isOwner(),
            'staff' => $user->hasRole(RoleName::Owner, RoleName::Editor),
            default => false,
        };
    }

    private function assertRequirements(Content $content, ContentStatus $to): void
    {
        if ($to === ContentStatus::ScriptApproved
            && ! $content->scripts()->where('status', ScriptStatus::Approved)->exists()) {
            throw new DomainException('Belum ada naskah yang disetujui.');
        }

        if ($to === ContentStatus::InProduction && $content->status === ContentStatus::PreProduction
            && ! $content->storyboards()->exists()) {
            throw new DomainException('Tambahkan minimal satu scene di Storyboard sebelum produksi.');
        }

        if ($to === ContentStatus::ReadyForQc && $content->finalAsset()->doesntExist()) {
            throw new DomainException('Pilih Final Video (MP4) di tab Assets sebelum dikirim ke QC.');
        }
    }
}
