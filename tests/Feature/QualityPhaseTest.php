<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\AssetCategory;
use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\Priority;
use App\Enums\QcResult;
use App\Livewire\Approvals\ApprovalQueue;
use App\Livewire\Approvals\ApprovalReview;
use App\Livewire\Quality\QcChecklist;
use App\Livewire\Quality\QcQueue;
use App\Livewire\Settings\QcChecklistManager;
use App\Models\Approval;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentAsset;
use App\Models\QcChecklistTemplate;
use App\Models\QcReview;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\AssetStorageService;
use App\Services\ContentService;
use App\Services\ContentWorkflowService;
use App\Services\QcService;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class QualityPhaseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->owner = $this->userWithRole('owner');
        $this->editor = $this->userWithRole('editor');
        $this->reviewer = $this->userWithRole('reviewer');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->syncRoles([$role]);

        return $user;
    }

    private function asset(Content $content, AssetCategory $category, string $ext): ContentAsset
    {
        return ContentAsset::create([
            'content_id' => $content->id, 'category' => $category, 'name' => $category->value.'-'.uniqid(),
            'original_name' => 'file.'.$ext, 'disk' => 'local', 'file_path' => 'content-assets/x-'.uniqid().'.'.$ext,
            'mime_type' => $ext === 'mp4' ? 'video/mp4' : 'image/png', 'extension' => $ext, 'size' => 10,
            'checksum' => str_repeat('a', 64), 'uploaded_by' => $this->editor->id,
        ]);
    }

    /** Konten siap QC dengan video final terpilih. */
    private function readyContent(string $title = 'Tes'): Content
    {
        $this->actingAs($this->owner);
        $content = app(ContentService::class)->create([
            'category_id' => Category::firstOrFail()->id, 'title' => $title,
            'target_platform' => Platform::Both, 'priority' => Priority::Medium,
        ]);
        $final = $this->asset($content, AssetCategory::FinalVideo, 'mp4');
        $content->forceFill(['final_asset_id' => $final->id, 'status' => ContentStatus::ReadyForQc])->save();

        return $content->fresh();
    }

    private function passEverything(QcReview $review): void
    {
        foreach ($review->results as $row) {
            app(QcService::class)->markItem($review, $row->id, true, $this->reviewer);
        }
    }

    private function toApproval(Content $content): QcReview
    {
        $qc = app(QcService::class);
        $review = $qc->start($content, $this->reviewer);
        $this->passEverything($review);
        $qc->complete($review, QcResult::Passed, null, $this->reviewer);

        return $review->fresh();
    }

    private function assertRejected(callable $action, string $why): void
    {
        try {
            $action();
            $this->fail("Seharusnya ditolak: {$why}");
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_checklist_templates_are_seeded(): void
    {
        $this->assertSame(9, QcChecklistTemplate::where('type', 'technical')->count());
        $this->assertSame(11, QcChecklistTemplate::where('type', 'creative')->count());
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(20, QcChecklistTemplate::count());
    }

    public function test_only_owner_or_reviewer_can_start_qc_and_only_when_ready(): void
    {
        $content = $this->readyContent();
        $qc = app(QcService::class);

        $this->assertRejected(fn () => $qc->start($content, $this->editor), 'editor tidak boleh QC');

        $review = $qc->start($content, $this->reviewer);
        $this->assertSame(1, $review->round);
        $this->assertSame(20, $review->results()->count());
        $this->assertSame($content->final_asset_id, $review->asset_id);
        $this->assertSame($review->id, $qc->start($content, $this->owner)->id, 'review terbuka dipakai ulang');

        $other = $this->readyContent('Lain');
        $other->forceFill(['status' => ContentStatus::Rendering])->save();
        $this->assertRejected(fn () => $qc->start($other, $this->reviewer), 'status bukan Ready for QC');
    }

    public function test_unchecked_item_never_counts_as_passed(): void
    {
        $content = $this->readyContent();
        $qc = app(QcService::class);
        $review = $qc->start($content, $this->reviewer);
        $rows = $review->results;

        // Semua lulus kecuali satu yang dibiarkan belum diperiksa.
        foreach ($rows->skip(1) as $row) {
            $qc->markItem($review, $row->id, true, $this->reviewer);
        }

        $this->assertNull($rows->first()->fresh()->is_passed);
        $this->assertRejected(fn () => $qc->complete($review, QcResult::Passed, null, $this->reviewer), 'ada item belum diperiksa');
        $this->assertSame(ContentStatus::ReadyForQc, $content->fresh()->status);
        $this->assertSame(QcResult::Pending, $review->fresh()->result);
    }

    public function test_failed_item_blocks_passed(): void
    {
        $content = $this->readyContent();
        $qc = app(QcService::class);
        $review = $qc->start($content, $this->reviewer);
        $this->passEverything($review);
        $qc->markItem($review, $review->results->first()->id, false, $this->reviewer);

        $this->assertRejected(fn () => $qc->complete($review, QcResult::Passed, null, $this->reviewer), 'ada item gagal');
    }

    public function test_failed_or_needs_revision_requires_notes_and_moves_to_revision(): void
    {
        $content = $this->readyContent();
        $qc = app(QcService::class);
        $review = $qc->start($content, $this->reviewer);

        $this->assertRejected(fn () => $qc->complete($review, QcResult::NeedsRevision, '   ', $this->reviewer), 'catatan kosong');
        $this->assertRejected(fn () => $qc->complete($review, QcResult::Pending, 'x', $this->reviewer), 'Pending bukan keputusan');

        $qc->complete($review, QcResult::NeedsRevision, 'Subtitle terpotong di detik 12', $this->reviewer);

        $this->assertSame(ContentStatus::Revision, $content->fresh()->status);
        $this->assertSame(QcResult::NeedsRevision, $review->fresh()->result);
        $this->assertSame('Subtitle terpotong di detik 12', $review->fresh()->notes);
        $this->assertDatabaseHas('activity_logs', ['action' => 'qc.completed', 'content_id' => $content->id]);
    }

    public function test_passed_moves_to_ready_for_approval(): void
    {
        $content = $this->readyContent();
        $review = $this->toApproval($content);

        $this->assertSame(QcResult::Passed, $review->result);
        $this->assertSame(ContentStatus::ReadyForApproval, $content->fresh()->status);
    }

    public function test_new_round_after_revision_and_history_is_kept(): void
    {
        $content = $this->readyContent();
        $qc = app(QcService::class);
        $first = $qc->start($content, $this->reviewer);
        $qc->complete($first, QcResult::Failed, 'Audio pecah', $this->reviewer);

        $this->actingAs($this->editor);
        $workflow = app(ContentWorkflowService::class);
        $workflow->move($content->fresh(), ContentStatus::Rendering, $this->editor);
        $workflow->move($content->fresh(), ContentStatus::ReadyForQc, $this->editor);

        $second = $qc->start($content->fresh(), $this->reviewer);
        $this->assertSame(2, $second->round);
        $this->assertSame(2, QcReview::where('content_id', $content->id)->count());
        $this->assertSame(QcResult::Failed, $first->fresh()->result);
    }

    public function test_checklist_snapshot_does_not_change_when_template_is_edited(): void
    {
        $content = $this->readyContent();
        $review = app(QcService::class)->start($content, $this->reviewer);
        $template = QcChecklistTemplate::orderBy('id')->first();
        $original = $template->item;
        $template->update(['item' => 'Diubah Owner']);

        $this->assertSame($original, $review->results()->where('template_id', $template->id)->value('checklist_item'));
    }

    public function test_only_active_templates_are_used(): void
    {
        QcChecklistTemplate::where('type', 'creative')->update(['is_active' => false]);
        $review = app(QcService::class)->start($this->readyContent(), $this->reviewer);
        $this->assertSame(9, $review->results()->count());

        QcChecklistTemplate::query()->update(['is_active' => false]);
        $other = $this->readyContent('B');
        $this->assertRejected(fn () => app(QcService::class)->start($other, $this->reviewer), 'tanpa item aktif');
    }

    public function test_system_transitions_cannot_be_done_manually(): void
    {
        $content = $this->readyContent();
        $workflow = app(ContentWorkflowService::class);

        $this->assertRejected(fn () => $workflow->move($content, ContentStatus::ReadyForApproval, $this->owner), 'lewati QC');
        $this->assertSame([ContentStatus::Rendering], $workflow->allowedTargets(ContentStatus::ReadyForQc, $this->owner));

        $content->forceFill(['status' => ContentStatus::ReadyForApproval])->save();
        $this->assertRejected(fn () => $workflow->move($content->fresh(), ContentStatus::Approved, $this->owner), 'lewati approval');
        $this->assertSame([], $workflow->allowedTargets(ContentStatus::ReadyForApproval, $this->owner));
    }

    public function test_only_owner_can_approve_and_approval_does_not_publish(): void
    {
        $content = $this->readyContent();
        $this->toApproval($content);
        $service = app(ApprovalService::class);

        $this->assertRejected(fn () => $service->approve($content, $this->reviewer), 'reviewer');
        $this->assertRejected(fn () => $service->approve($content, $this->editor), 'editor');

        $approval = $service->approve($content, $this->owner, 'Mantap');

        $this->assertSame(ApprovalStatus::Approved, $approval->approval_status);
        $this->assertSame(ContentStatus::Approved, $content->fresh()->status);
        $this->assertNotSame(ContentStatus::Published, $content->fresh()->status);
        $this->assertSame($content->final_asset_id, $approval->asset_id);
        $this->assertNotNull($approval->qc_review_id);
        $this->assertRejected(fn () => $service->approve($content, $this->owner), 'sudah Approved');
    }

    public function test_reject_and_request_revision_need_notes_and_return_to_revision(): void
    {
        $service = app(ApprovalService::class);

        $a = $this->readyContent('A');
        $this->toApproval($a);
        $this->assertRejected(fn () => $service->reject($a, $this->owner, ''), 'catatan wajib');
        $service->reject($a, $this->owner, 'Hook kurang kuat');
        $this->assertSame(ContentStatus::Revision, $a->fresh()->status);
        $this->assertSame(ApprovalStatus::Rejected, Approval::where('content_id', $a->id)->firstOrFail()->approval_status);

        $b = $this->readyContent('B');
        $this->toApproval($b);
        $this->assertRejected(fn () => $service->requestRevision($b, $this->owner, null), 'catatan wajib');
        $service->requestRevision($b, $this->owner, 'Ganti backsound');
        $this->assertSame(ContentStatus::Revision, $b->fresh()->status);
    }

    public function test_replacing_final_video_after_qc_invalidates_and_returns_to_ready_for_qc(): void
    {
        $content = $this->readyContent();
        $review = $this->toApproval($content);
        app(ApprovalService::class)->approve($content, $this->owner);
        $this->assertSame(ContentStatus::Approved, $content->fresh()->status);

        $newFinal = $this->asset($content, AssetCategory::FinalVideo, 'mp4');
        app(AssetStorageService::class)->select($content->fresh(), $newFinal, 'final');

        $fresh = $content->fresh();
        $this->assertSame(ContentStatus::ReadyForQc, $fresh->status);
        $this->assertSame($newFinal->id, $fresh->final_asset_id);
        $this->assertNotNull($review->fresh()->invalidated_at);
        $this->assertNotNull(Approval::where('content_id', $content->id)->firstOrFail()->invalidated_at);
        $this->assertNull(app(QcService::class)->openReview($fresh));

        // QC baru harus dimulai dari nol, dan putaran bertambah.
        $this->assertSame(2, app(QcService::class)->start($fresh, $this->reviewer)->round);
    }

    public function test_replacing_final_video_during_open_qc_cancels_that_review(): void
    {
        $content = $this->readyContent();
        $qc = app(QcService::class);
        $review = $qc->start($content, $this->reviewer);

        $newFinal = $this->asset($content, AssetCategory::FinalVideo, 'mp4');
        app(AssetStorageService::class)->select($content->fresh(), $newFinal, 'final');

        $this->assertNotNull($review->fresh()->invalidated_at);
        $this->assertRejected(fn () => $qc->markItem($review->fresh(), $review->results()->first()->id, true, $this->reviewer), 'review dibatalkan');
        $this->assertRejected(fn () => $qc->complete($review->fresh(), QcResult::Passed, null, $this->reviewer), 'review dibatalkan');
    }

    public function test_approval_needs_valid_qc_for_current_final_video(): void
    {
        $content = $this->readyContent();
        // Dipaksa ke Ready for Approval tanpa QC: harus tetap ditolak.
        $content->forceFill(['status' => ContentStatus::ReadyForApproval])->save();

        $this->assertRejected(fn () => app(ApprovalService::class)->approve($content->fresh(), $this->owner), 'tanpa QC Passed');
    }

    public function test_changing_thumbnail_after_approval_returns_to_ready_for_approval(): void
    {
        $content = $this->readyContent();
        $this->toApproval($content);
        app(ApprovalService::class)->approve($content, $this->owner);

        $thumb = $this->asset($content, AssetCategory::Thumbnail, 'png');
        app(AssetStorageService::class)->select($content->fresh(), $thumb, 'thumbnail');

        $this->assertSame(ContentStatus::ReadyForApproval, $content->fresh()->status);
        $this->assertNotNull(Approval::where('content_id', $content->id)->firstOrFail()->invalidated_at);
    }

    public function test_published_content_files_stay_locked(): void
    {
        $content = $this->readyContent();
        $content->forceFill(['status' => ContentStatus::Published])->save();
        $other = $this->asset($content, AssetCategory::FinalVideo, 'mp4');

        $this->assertRejected(fn () => app(AssetStorageService::class)->select($content->fresh(), $other, 'final'), 'sudah publish');
    }

    public function test_qc_checklist_component_full_flow(): void
    {
        $content = $this->readyContent();

        Livewire::actingAs($this->editor)->test(QcChecklist::class, ['contentId' => $content->id])->call('startQc')->assertForbidden();

        $component = Livewire::actingAs($this->reviewer)->test(QcChecklist::class, ['contentId' => $content->id])
            ->assertSee('Mulai QC')
            ->call('startQc')
            ->assertSee('QC putaran 1')
            ->call('finishQc', 'passed')
            ->assertHasErrors('qc');
        $this->assertSame(ContentStatus::ReadyForQc, $content->fresh()->status);

        foreach (QcReview::firstOrFail()->results as $row) {
            $component->call('markItem', $row->id, 'pass');
        }

        $component->call('finishQc', 'passed')->assertHasNoErrors();
        $this->assertSame(ContentStatus::ReadyForApproval, $content->fresh()->status);
    }

    public function test_qc_component_saves_item_notes_and_rejects_foreign_item_ids(): void
    {
        $content = $this->readyContent();
        $other = $this->readyContent('Lain');
        $otherReview = app(QcService::class)->start($other, $this->reviewer);
        $foreignId = $otherReview->results()->first()->id;

        $component = Livewire::actingAs($this->reviewer)->test(QcChecklist::class, ['contentId' => $content->id])->call('startQc');
        $mine = QcReview::where('content_id', $content->id)->firstOrFail()->results()->first();

        $component->set("itemNotes.{$mine->id}", 'Cek detik 3')->call('saveItemNote', $mine->id);
        $this->assertSame('Cek detik 3', $mine->fresh()->notes);

        $component->call('markItem', $foreignId, 'pass')->assertHasErrors('qc');
        $this->assertNull($otherReview->results()->first()->is_passed);
    }

    public function test_approval_review_component_permissions(): void
    {
        $content = $this->readyContent();
        $this->toApproval($content);

        Livewire::actingAs($this->reviewer)->test(ApprovalReview::class, ['contentId' => $content->id])
            ->assertSee('Hanya Owner yang dapat menyetujui')
            ->call('approveContent')->assertForbidden();

        Livewire::actingAs($this->owner)->test(ApprovalReview::class, ['contentId' => $content->id])
            ->call('rejectContent')->assertHasErrors('approval')
            ->set('decisionNotes', 'Perlu hook baru')->call('rejectContent')->assertHasNoErrors();

        $this->assertSame(ContentStatus::Revision, $content->fresh()->status);
    }

    public function test_pages_render_and_queues_list_the_right_contents(): void
    {
        $qc = $this->readyContent('Antre QC');
        $ap = $this->readyContent('Antre Approval');
        $this->toApproval($ap);

        Livewire::actingAs($this->reviewer)->test(QcQueue::class)->assertSee('Antre QC')->assertDontSee('Antre Approval');
        Livewire::actingAs($this->reviewer)->test(ApprovalQueue::class)->assertSee('Antre Approval')->assertDontSee('Antre QC');

        $this->actingAs($this->reviewer)->get(route('quality.index'))->assertOk();
        $this->actingAs($this->reviewer)->get(route('approvals.index'))->assertOk();
        $this->actingAs($this->reviewer)->get(route('contents.show', ['content' => $qc, 'tab' => 'qc']))->assertOk();
        $this->actingAs($this->owner)->get(route('contents.show', ['content' => $ap, 'tab' => 'approval']))->assertOk();
        $this->actingAs($this->owner)->get(route('approvals.show', $ap))->assertRedirect(route('contents.show', ['content' => $ap, 'tab' => 'approval']));
    }

    public function test_checklist_settings_are_owner_only_and_manageable(): void
    {
        $this->actingAs($this->reviewer)->get(route('settings.qc-checklist'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('settings.qc-checklist'))->assertOk();

        Livewire::actingAs($this->owner)->test(QcChecklistManager::class)
            ->set('type', 'technical')->set('item', 'Loudness konsisten')->call('saveItem')->assertHasNoErrors();
        $new = QcChecklistTemplate::where('item', 'Loudness konsisten')->firstOrFail();
        $this->assertSame(10, $new->sort_order);

        Livewire::actingAs($this->owner)->test(QcChecklistManager::class)
            ->call('shiftItem', $new->id, -1)->call('toggleActive', $new->id)->call('deleteItem', $new->id);
        $this->assertDatabaseMissing('qc_checklist_templates', ['id' => $new->id]);

        Livewire::actingAs($this->owner)->test(QcChecklistManager::class)->set('item', '')->call('saveItem')->assertHasErrors('item');
        Livewire::actingAs($this->reviewer)->test(QcChecklistManager::class)->call('saveItem')->assertForbidden();
    }

    public function test_deleting_a_template_keeps_review_history(): void
    {
        $content = $this->readyContent();
        $review = app(QcService::class)->start($content, $this->reviewer);
        $template = QcChecklistTemplate::orderBy('id')->first();
        $text = $template->item;
        $template->delete();

        $this->assertTrue($review->results()->where('checklist_item', $text)->whereNull('template_id')->exists());
        $this->assertSame(20, $review->results()->count());
    }
}
