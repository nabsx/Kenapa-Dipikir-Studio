<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\IdeaStatus;
use App\Enums\ScriptStatus;
use App\Livewire\Scripts\ScriptEditor;
use App\Livewire\Settings\CategoryManager;
use App\Models\Category;
use App\Models\ContentIdea;
use App\Models\PromptTemplate;
use App\Models\User;
use App\Services\IdeaConversionService;
use App\Services\PromptService;
use App\Services\ScriptVersionService;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CoreContentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->owner = $this->userWithRole('owner');
        $this->actingAs($this->owner);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->syncRoles([$role]);

        return $user;
    }

    private function idea(string $status = 'selected'): ContentIdea
    {
        return ContentIdea::create([
            'category_id' => Category::firstOrFail()->id, 'title' => 'Kenapa diskon terasa hemat',
            'priority' => 2, 'status' => $status,
        ]);
    }

    private function data(string $text): array
    {
        return ['title' => 'Judul', 'script_text' => $text, 'hook' => '', 'voice_style' => ''];
    }

    public function test_all_pages_render(): void
    {
        $content = app(IdeaConversionService::class)->convert($this->idea());

        foreach (['/dashboard', '/ideas', '/contents', "/contents/{$content->id}", "/contents/{$content->id}?tab=script",
            "/contents/{$content->id}?tab=activity", '/scripts', '/prompts', '/settings/users', '/settings/categories'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_reviewer_cannot_open_idea_bank(): void
    {
        $this->actingAs($this->userWithRole('reviewer'))->get('/ideas')->assertForbidden();
    }

    public function test_conversion_creates_unique_codes_and_keeps_idea(): void
    {
        $service = app(IdeaConversionService::class);
        $idea = $this->idea();
        $first = $service->convert($idea);
        $second = $service->convert($this->idea());

        $this->assertNotSame($first->content_code, $second->content_code);
        $this->assertMatchesRegularExpression('/^KDP-\d{4}-0001$/', $first->content_code);
        $this->assertSame(IdeaStatus::Converted, $idea->fresh()->status);
        $this->expectException(DomainException::class);
        $service->convert($idea->fresh());
    }

    public function test_script_versions_and_approval(): void
    {
        $content = app(IdeaConversionService::class)->convert($this->idea());
        $service = app(ScriptVersionService::class);

        $v1 = $service->saveDraft($content, $this->data('<happy> Halo dunia'), null, null);
        $v1 = $service->saveDraft($content, $this->data('<happy> Halo semua'), $v1->id, $v1->lock_version);
        $this->assertSame(1, $v1->version);
        $this->assertSame('<happy> Halo semua', $v1->script_text);

        $service->submit($v1);
        $service->approve($v1->fresh());
        $this->assertSame(ScriptStatus::Approved, $v1->fresh()->status);
        $this->assertSame(ContentStatus::ScriptApproved, $content->fresh()->status);

        $v1 = $v1->fresh();
        $v2 = $service->saveDraft($content, $this->data('Naskah baru'), $v1->id, $v1->lock_version);
        $this->assertSame(2, $v2->version);
        $this->assertSame('<happy> Halo semua', $v1->fresh()->script_text);
    }

    public function test_stale_save_is_rejected(): void
    {
        $content = app(IdeaConversionService::class)->convert($this->idea());
        $service = app(ScriptVersionService::class);
        $v1 = $service->saveDraft($content, $this->data('Satu'), null, null);
        $service->saveDraft($content, $this->data('Dua'), $v1->id, 1);

        $this->expectException(DomainException::class);
        $service->saveDraft($content, $this->data('Tiga'), $v1->id, 1);
    }

    public function test_editor_cannot_approve_script(): void
    {
        $content = app(IdeaConversionService::class)->convert($this->idea());

        Livewire::actingAs($this->userWithRole('editor'))->test(ScriptEditor::class, ['content' => $content])
            ->set('scriptText', 'Halo')
            ->call('submitForReview')
            ->call('approveScript')
            ->assertForbidden();
    }

    public function test_prompt_content_change_creates_version(): void
    {
        $service = app(PromptService::class);
        $data = ['name' => 'Style', 'category' => 'image_generation', 'prompt_content' => 'A', 'status' => 'active'];
        $first = $service->create($data);
        $second = $service->update($first, ['prompt_content' => 'B'] + $data);

        $this->assertSame(2, $second->version);
        $this->assertSame(1, PromptTemplate::where('is_latest', true)->count());
        $this->assertSame('A', $first->fresh()->prompt_content);
    }

    public function test_used_category_cannot_be_deleted(): void
    {
        $idea = $this->idea();

        Livewire::test(CategoryManager::class)->call('delete', $idea->category_id);

        $this->assertDatabaseHas('categories', ['id' => $idea->category_id]);
    }
}
