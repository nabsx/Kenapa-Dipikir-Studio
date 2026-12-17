<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\ContentStatus;
use App\Enums\QcResult;
use App\Enums\RoleName;
use App\Models\Approval;
use App\Models\Content;
use App\Models\QcChecklistResult;
use App\Models\QcChecklistTemplate;
use App\Models\QcReview;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Alur QC. Item yang belum diperiksa (is_passed = NULL) TIDAK PERNAH dihitung lulus.
 */
class QcService
{
    public function __construct(private ActivityLogger $logger, private ContentWorkflowService $workflow) {}

    public function canReview(User $user): bool
    {
        return $user->hasRole(RoleName::Owner, RoleName::Reviewer);
    }

    /** Review yang sedang berjalan (belum diputuskan dan masih berlaku). */
    public function openReview(Content $content): ?QcReview
    {
        return QcReview::where('content_id', $content->id)->where('result', QcResult::Pending->value)
            ->whereNull('invalidated_at')->orderByDesc('round')->first();
    }

    /** Review terbaru yang belum dibatalkan, apa pun hasilnya. */
    public function latestValid(Content $content): ?QcReview
    {
        return QcReview::where('content_id', $content->id)->whereNull('invalidated_at')->orderByDesc('round')->first();
    }

    public function start(Content $content, User $user): QcReview
    {
        $this->assertCanReview($user);

        return DB::transaction(function () use ($content, $user) {
            $locked = Content::whereKey($content->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ContentStatus::ReadyForQc) {
                throw new DomainException('QC hanya bisa dimulai saat konten berstatus Ready for QC.');
            }

            if (! $locked->final_asset_id) {
                throw new DomainException('Konten belum punya Final Video.');
            }

            if ($open = $this->openReview($locked)) {
                return $open;
            }

            $templates = QcChecklistTemplate::where('is_active', true)->orderBy('type')->orderBy('sort_order')->orderBy('id')->get();

            if ($templates->isEmpty()) {
                throw new DomainException('Belum ada item checklist aktif. Owner dapat menambahkannya di Settings.');
            }

            $review = QcReview::create([
                'content_id' => $locked->id,
                'asset_id' => $locked->final_asset_id,
                'round' => (int) QcReview::where('content_id', $locked->id)->max('round') + 1,
                'reviewer_id' => $user->id,
                'result' => QcResult::Pending,
            ]);

            foreach ($templates as $template) {
                QcChecklistResult::create([
                    'qc_review_id' => $review->id,
                    'template_id' => $template->id,
                    'type' => $template->type,
                    'checklist_item' => $template->item,
                    'sort_order' => $template->sort_order,
                    'is_passed' => null,
                ]);
            }

            $this->logger->log('qc.started', "{$locked->content_code}: QC putaran {$review->round} dimulai", $review, $locked);

            return $review;
        });
    }

    /** @param bool|null $passed true = lulus, false = gagal, null = kembali ke belum diperiksa */
    public function markItem(QcReview $review, int $resultId, ?bool $passed, User $user): void
    {
        $this->updateItem($review, $resultId, $user, function (QcChecklistResult $row) use ($passed, $user) {
            $row->is_passed = $passed;
            $row->reviewer_id = $passed === null ? null : $user->id;
            $row->reviewed_at = $passed === null ? null : now();
        });
    }

    public function noteItem(QcReview $review, int $resultId, ?string $notes, User $user): void
    {
        $notes = trim((string) $notes);

        if (mb_strlen($notes) > 2000) {
            throw new DomainException('Catatan item maksimal 2000 karakter.');
        }

        $this->updateItem($review, $resultId, $user, function (QcChecklistResult $row) use ($notes) {
            $row->notes = $notes === '' ? null : $notes;
        });
    }

    public function complete(QcReview $review, QcResult $decision, ?string $notes, User $user): void
    {
        $this->assertCanReview($user);

        if ($decision === QcResult::Pending) {
            throw new DomainException('Pilih keputusan: Passed, Failed, atau Needs Revision.');
        }

        $notes = trim((string) $notes);

        if (mb_strlen($notes) > 5000) {
            throw new DomainException('Catatan maksimal 5000 karakter.');
        }

        DB::transaction(function () use ($review, $decision, $notes, $user) {
            [$locked, $content] = $this->lockOpen($review);
            $rows = $locked->results()->get();

            if ($decision === QcResult::Passed) {
                $this->assertAllPassed($rows);
            } elseif ($notes === '') {
                throw new DomainException('Catatan wajib diisi agar editor tahu apa yang harus direvisi.');
            }

            $locked->forceFill([
                'result' => $decision,
                'notes' => $notes === '' ? null : $notes,
                'reviewer_id' => $user->id,
                'reviewed_at' => now(),
            ])->save();

            $this->workflow->moveBySystem(
                $content,
                $decision === QcResult::Passed ? ContentStatus::ReadyForApproval : ContentStatus::Revision,
            );
            $this->logger->log('qc.completed', "{$content->content_code}: QC putaran {$locked->round} {$decision->label()}",
                $locked, $content, ['result' => QcResult::Pending->value], ['result' => $decision->value]);
        });
    }

    /**
     * Dipanggil AssetStorageService (dalam transaksi, konten terkunci) setelah video final diganti.
     * QC yang berjalan atau sudah lulus dan approval lama dibatalkan; konten kembali ke Ready for QC.
     */
    public function invalidateForNewFinal(Content $locked): void
    {
        $reviews = QcReview::where('content_id', $locked->id)
            ->whereIn('result', [QcResult::Pending->value, QcResult::Passed->value])
            ->whereNull('invalidated_at')->update(['invalidated_at' => now()]);

        $approvals = Approval::where('content_id', $locked->id)->where('approval_status', ApprovalStatus::Approved->value)
            ->whereNull('invalidated_at')->update(['invalidated_at' => now()]);

        if (in_array($locked->status, [ContentStatus::ReadyForApproval, ContentStatus::Approved], true)) {
            $this->workflow->moveBySystem($locked, ContentStatus::ReadyForQc);
        }

        if ($reviews || $approvals) {
            $this->logger->log('qc.invalidated', "{$locked->content_code}: video final diganti, hasil QC dan approval lama dibatalkan", null, $locked);
        }
    }

    private function updateItem(QcReview $review, int $resultId, User $user, callable $change): void
    {
        $this->assertCanReview($user);

        DB::transaction(function () use ($review, $resultId, $change) {
            [$locked] = $this->lockOpen($review);
            $row = QcChecklistResult::where('qc_review_id', $locked->id)->whereKey($resultId)->lockForUpdate()->first();

            if (! $row) {
                throw new DomainException('Item checklist tidak ditemukan.');
            }

            $change($row);
            $row->save();
        });
    }

    /** @return array{0: QcReview, 1: Content} review dan konten, keduanya terkunci dan sudah divalidasi */
    private function lockOpen(QcReview $review): array
    {
        $content = Content::whereKey($review->content_id)->lockForUpdate()->firstOrFail();
        $locked = QcReview::whereKey($review->id)->lockForUpdate()->firstOrFail();

        if (! $locked->isOpen()) {
            throw new DomainException('Review QC ini sudah selesai atau dibatalkan. Muat ulang halaman.');
        }

        if ($content->status !== ContentStatus::ReadyForQc || $locked->asset_id !== $content->final_asset_id) {
            throw new DomainException('Video final berubah atau konten tidak lagi di tahap QC. Muat ulang halaman.');
        }

        return [$locked, $content];
    }

    private function assertAllPassed($rows): void
    {
        if ($rows->isEmpty()) {
            throw new DomainException('Review ini tidak punya item checklist.');
        }

        $unchecked = $rows->whereNull('is_passed')->count();
        $failed = $rows->where('is_passed', false)->count();

        if ($unchecked > 0) {
            throw new DomainException("{$unchecked} item belum diperiksa. Semua item harus diperiksa dan lulus sebelum Passed.");
        }

        if ($failed > 0) {
            throw new DomainException("{$failed} item gagal. Pilih Failed atau Needs Revision, bukan Passed.");
        }
    }

    private function assertCanReview(User $user): void
    {
        if (! $this->canReview($user)) {
            throw new DomainException('Hanya Owner atau Reviewer yang boleh melakukan QC.');
        }
    }
}
