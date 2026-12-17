<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\Platform;
use App\Enums\Priority;
use App\Enums\ScriptStatus;
use App\Livewire\Production\ProductionBoard;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentAsset;
use App\Models\ProductionTask;
use App\Models\Script;
use App\Models\User;
use App\Services\ContentService;
use App\Services\ContentWorkflowService;
use App\Services\ProductionTaskService;
use App\Services\StoryboardService;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionPhaseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->owner = $this->userWithRole('owner');
        $this->editor = $this->userWithRole('editor');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->syncRoles([$role]);

        return $user;
    }

    private function content(string $title = 'Tes'): Content
    {
        $this->actingAs($this->owner);

        return app(ContentService::class)->create([
            'category_id' => Category::firstOrFail()->id, 'title' => $title,
            'target_platform' => Platform::Both, 'priority' => Priority::Medium,
        ]);
    }

    private function scene(Content $content, string $title = 'Scene'): void
    {
        app(StoryboardService::class)->add($content, ['scene_title' => $title, 'status' => 'draft']);
    }

    private function upload(Content $content, string $category, UploadedFile $file, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->editor)->post('/assets', [
            'content_code' => $content->content_code, 'category' => $category, 'file' => $file,
        ]);
    }

    public function test_editor_can_upload_audio_and_file_is_stored(): void
    {
        $content = $this->content();

        $this->upload($content, 'voice_over', UploadedFile::fake()->create('vo.mp3', 500, 'audio/mpeg'))
            ->assertSessionHasNoErrors();

        $asset = ContentAsset::firstOrFail();
        $this->assertSame($content->id, $asset->content_id);
        Storage::disk('local')->assertExists($asset->file_path);
        $this->actingAs($this->editor)->get(route('assets.file', $asset))->assertOk();
    }

    public function test_reviewer_cannot_upload_but_can_view(): void
    {
        $content = $this->content();
        $reviewer = $this->userWithRole('reviewer');

        $this->upload($content, 'voice_over', UploadedFile::fake()->create('vo.mp3', 10, 'audio/mpeg'), $reviewer)->assertForbidden();

        $this->upload($content, 'voice_over', UploadedFile::fake()->create('vo.mp3', 10, 'audio/mpeg'));
        $this->actingAs($reviewer)->get(route('assets.download', ContentAsset::firstOrFail()))->assertOk();
    }

    public function test_dangerous_or_mismatched_files_are_rejected(): void
    {
        $content = $this->content();

        $this->upload($content, 'thumbnail', UploadedFile::fake()->create('evil.php', 5, 'text/x-php'))
            ->assertSessionHasErrors('file');
        $this->upload($content, 'final_video', UploadedFile::fake()->create('audio.mp3', 5, 'audio/mpeg'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('content_assets', 0);
    }

    public function test_guest_cannot_download_files(): void
    {
        $content = $this->content();
        $this->upload($content, 'voice_over', UploadedFile::fake()->create('vo.mp3', 10, 'audio/mpeg'));
        auth()->logout();

        $this->get(route('assets.file', ContentAsset::firstOrFail()))->assertRedirect('/login');
    }

    public function test_final_video_cannot_be_deleted_while_selected(): void
    {
        $content = $this->content();
        $this->upload($content, 'final_video', UploadedFile::fake()->create('final.mp4', 100, 'video/mp4'));
        $asset = ContentAsset::firstOrFail();
        $service = app(\App\Services\AssetStorageService::class);
        $service->select($content, $asset, 'final');

        try {
            $service->deleteAsset($asset);
            $this->fail('Seharusnya ditolak.');
        } catch (DomainException) {
            Storage::disk('local')->assertExists($asset->file_path);
        }
    }

    public function test_workflow_requirements_and_roles(): void
    {
        $content = $this->content();
        $workflow = app(ContentWorkflowService::class);

        try {
            $workflow->move($content, ContentStatus::ScriptApproved, $this->owner);
            $this->fail('Butuh naskah approved.');
        } catch (DomainException) {
        }

        Script::create(['content_id' => $content->id, 'version' => 1, 'title' => 'x', 'script_text' => 'x', 'status' => ScriptStatus::Approved]);

        try {
            $workflow->move($content, ContentStatus::ScriptApproved, $this->editor);
            $this->fail('Editor tidak boleh.');
        } catch (DomainException) {
        }

        $workflow->move($content, ContentStatus::ScriptApproved, $this->owner);
        $workflow->move($content, ContentStatus::PreProduction, $this->editor);

        try {
            $workflow->move($content, ContentStatus::InProduction, $this->editor);
            $this->fail('Butuh scene.');
        } catch (DomainException) {
        }

        $this->scene($content);
        $workflow->move($content, ContentStatus::InProduction, $this->editor);
        $workflow->move($content, ContentStatus::Rendering, $this->editor);

        try {
            $workflow->move($content, ContentStatus::ReadyForQc, $this->editor);
            $this->fail('Butuh video final.');
        } catch (DomainException) {
        }

        $this->upload($content, 'final_video', UploadedFile::fake()->create('final.mp4', 100, 'video/mp4'));
        app(\App\Services\AssetStorageService::class)->select($content, ContentAsset::firstOrFail(), 'final');
        $workflow->move($content, ContentStatus::ReadyForQc, $this->editor);
        $this->assertSame(ContentStatus::ReadyForQc, $content->fresh()->status);

        $this->expectException(DomainException::class);
        $workflow->move($content, ContentStatus::Published, $this->owner);
    }

    public function test_storyboard_numbering_duplicate_move_delete(): void
    {
        $content = $this->content();
        $service = app(StoryboardService::class);
        foreach (['A', 'B', 'C'] as $title) {
            $this->scene($content, $title);
        }

        $titles = fn () => $content->storyboards()->pluck('scene_title', 'scene_number')->all();
        $this->assertSame([1 => 'A', 2 => 'B', 3 => 'C'], $titles());

        $service->duplicate($content->storyboards()->first());
        $this->assertSame([1 => 'A', 2 => 'A (salinan)', 3 => 'B', 4 => 'C'], $titles());

        $service->move($content, $content->storyboards()->get()->last()->id, 0);
        $this->assertSame('C', $titles()[1]);

        $service->moveBy($content, $content->storyboards()->first()->id, 1);
        $this->assertSame('C', $titles()[2]);

        $service->delete($content->storyboards()->first());
        $this->assertSame([1, 2, 3], array_keys($titles()));
    }

    public function test_board_rejects_invalid_drop_and_reorders_column(): void
    {
        $a = $this->content('A');
        $b = $this->content('B');

        Livewire::actingAs($this->owner)->test(ProductionBoard::class)
            ->call('moveTo', $a->id, 'published')
            ->assertDispatched('toast');
        $this->assertSame(ContentStatus::Planning, $a->fresh()->status);

        Livewire::actingAs($this->owner)->test(ProductionBoard::class)
            ->call('sortCard', $b->id, 0, 'planning');
        $this->assertSame($b->id, Content::where('status', 'planning')->orderBy('board_position')->orderBy('id')->value('id'));

        // Tanpa argumen group (kartu hanya diurutkan ulang di kolomnya sendiri).
        Livewire::actingAs($this->owner)->test(ProductionBoard::class)
            ->call('sortCard', $a->id, 0)
            ->assertHasNoErrors();
        $this->assertSame($a->id, Content::where('status', 'planning')->orderBy('board_position')->orderBy('id')->value('id'));
    }

    public function test_reviewer_cannot_use_board_actions(): void
    {
        $content = $this->content();

        Livewire::actingAs($this->userWithRole('reviewer'))->test(ProductionBoard::class)
            ->call('moveTo', $content->id, 'script_approved')
            ->assertForbidden();
    }

    public function test_task_progress_and_pages_render(): void
    {
        $content = $this->content();
        $service = app(ProductionTaskService::class);
        $first = $service->create($content, ['title' => 'Render']);
        $service->create($content, ['title' => 'Subtitle']);
        $service->setStatus($first, \App\Enums\TaskStatus::Done);

        $this->assertSame(50, ProductionTask::percent(1, 2));
        $this->assertNotNull($first->fresh()->completed_at);

        foreach (['/storyboards', '/production', '/assets', '/brand', "/contents/{$content->id}?tab=storyboard",
            "/contents/{$content->id}?tab=assets", "/contents/{$content->id}?tab=production"] as $url) {
            $this->actingAs($this->owner)->get($url)->assertOk();
        }
    }

    public function test_only_owner_manages_brand_assets(): void
    {
        $file = fn () => UploadedFile::fake()->create('logo.png', 20, 'image/png');
        $data = fn () => ['name' => 'Logo', 'category' => 'logo', 'file' => $file()];

        $this->actingAs($this->editor)->post('/brand', $data())->assertForbidden();
        $this->actingAs($this->owner)->post('/brand', $data())->assertSessionHasNoErrors();

        $asset = \App\Models\BrandAsset::firstOrFail();
        Storage::disk('local')->assertExists($asset->file_path);
        $this->actingAs($this->editor)->get(route('brand.file', $asset))->assertOk();
    }
}
