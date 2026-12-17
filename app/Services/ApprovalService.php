<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\ContentStatus;
use App\Enums\QcResult;
use App\Models\Approval;
use App\Models\Content;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Keputusan akhir ada di tangan Owner. Approved TIDAK otomatis publish. */
class ApprovalService
{
    public function __construct(
        private ActivityLogger $logger,
        private ContentWorkflowService $workflow,
        private QcService $qc,
    ) {}

    public function approve(Content $content, User $user, ?string $notes = null): Approval
    {
        return $this->decide($content, $user, ApprovalStatus::Approved, $notes);
    }

    public function reject(Content $content, User $user, ?string $notes): Approval
    {
        return $this->decide($content, $user, ApprovalStatus::Rejected, $notes);
    }

    public function requestRevision(Content $content, User $user, ?string $notes): Approval
    {
        return $this->decide($content, $user, ApprovalStatus::RevisionRequested, $notes);
    }

    /** Dipanggil AssetStorageService saat thumbnail diganti setelah konten Approved. */
    public function invalidateForNewThumbnail(Content $locked): void
    {
        if ($locked->status !== ContentStatus::Approved) {
            return;
        }

        Approval::where('content_id', $locked->id)->where('approval_status', ApprovalStatus::Approved->value)
            ->whereNull('invalidated_at')->update(['invalidated_at' => now()]);
        $this->workflow->moveBySystem($locked, ContentStatus::ReadyForApproval);
        $this->logger->log('approval.invalidated', "{$locked->content_code}: thumbnail diganti, approval lama dibatalkan", null, $locked);
    }

    private function decide(Content $content, User $user, ApprovalStatus $status, ?string $notes): Approval
    {
        if (! $user->isOwner()) {
            throw new DomainException('Hanya Owner yang boleh memutuskan approval.');
        }

        $notes = trim((string) $notes);

        if (mb_strlen($notes) > 5000) {
            throw new DomainException('Catatan maksimal 5000 karakter.');
        }

        if ($status !== ApprovalStatus::Approved && $notes === '') {
            throw new DomainException('Catatan wajib diisi agar editor tahu apa yang harus diperbaiki.');
        }

        return DB::transaction(function () use ($content, $user, $status, $notes) {
            $locked = Content::whereKey($content->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ContentStatus::ReadyForApproval) {
                throw new DomainException('Konten tidak sedang menunggu approval. Muat ulang halaman.');
            }

            $review = $this->qc->latestValid($locked);

            if (! $review || $review->result !== QcResult::Passed || $review->asset_id !== $locked->final_asset_id) {
                throw new DomainException('Tidak ada hasil QC Passed untuk video final saat ini. Konten perlu QC ulang.');
            }

            $approval = Approval::create([
                'content_id' => $locked->id,
                'qc_review_id' => $review->id,
                'asset_id' => $locked->final_asset_id,
                'approved_by' => $user->id,
                'approval_status' => $status,
                'approval_notes' => $notes === '' ? null : $notes,
                'approved_at' => now(),
            ]);

            $this->workflow->moveBySystem($locked, $status === ApprovalStatus::Approved ? ContentStatus::Approved : ContentStatus::Revision);
            $this->logger->log('approval.'.$status->value, "{$locked->content_code}: {$status->label()}", $approval, $locked);

            return $approval;
        });
    }
}
