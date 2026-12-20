<?php

namespace Tests\Feature;

use App\Livewire\Contents\ContentShow;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\BuildsStudioData;
use Tests\TestCase;

/** Satu tabel yang memeriksa siapa boleh membuka apa, untuk setiap peran. */
class AuthorizationMatrixTest extends TestCase
{
    use BuildsStudioData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    /** @return array<string, array{0: list<string>}> route => peran yang boleh (kosong = semua peran). */
    private function pageRules(): array
    {
        return [
            'dashboard' => [], 'contents.index' => [], 'scripts.index' => [], 'storyboards.index' => [], 'production' => [],
            'assets.index' => [], 'brand.index' => [], 'quality.index' => [], 'approvals.index' => [],
            'publishing.index' => [], 'analytics.index' => [],
            'ideas' => ['owner', 'editor'], 'prompts' => ['owner', 'editor'],
            'settings.users' => ['owner'], 'settings.categories' => ['owner'], 'settings.qc-checklist' => ['owner'],
            'activity-log.index' => ['owner'],
        ];
    }

    public function test_every_page_follows_the_role_matrix(): void
    {
        $users = [];
        foreach (['owner', 'editor', 'reviewer', 'publisher'] as $role) {
            $users[$role] = $this->userWithRole($role);
        }

        foreach ($this->pageRules() as $route => $allowed) {
            foreach ($users as $role => $user) {
                $expect = $allowed === [] || in_array($role, $allowed, true);
                $response = $this->actingAs($user)->get(route($route));
                $expect ? $response->assertOk() : $response->assertForbidden();
                $this->assertTrue(true, "{$route} sebagai {$role}: ".($expect ? 'boleh' : 'ditolak'));
            }
        }
    }

    public function test_content_pages_open_for_every_role(): void
    {
        $content = $this->makeContent();

        foreach (['owner', 'editor', 'reviewer', 'publisher'] as $role) {
            $user = $this->userWithRole($role);
            foreach (['overview', 'script', 'storyboard', 'assets', 'production', 'qc', 'approval', 'publishing', 'activity'] as $tab) {
                $this->actingAs($user)->get(route('contents.show', ['content' => $content, 'tab' => $tab]))->assertOk();
            }
        }
    }

    public function test_guests_are_sent_to_login_everywhere(): void
    {
        $content = $this->makeContent();
        auth()->logout();

        foreach (array_keys($this->pageRules()) as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }

        $this->get(route('contents.show', $content))->assertRedirect(route('login'));
        $this->post(route('assets.store'))->assertRedirect(route('login'));
        $this->post(route('brand.store'))->assertRedirect(route('login'));
    }

    public function test_inactive_user_is_logged_out_on_next_request(): void
    {
        $user = $this->userWithRole('owner', ['is_active' => false]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_with_several_roles_gets_the_union_of_permissions(): void
    {
        $user = $this->userWithRole(['reviewer', 'publisher']);

        $this->actingAs($user)->get(route('quality.index'))->assertOk();
        $this->assertTrue($user->can('perform-qc'));
        $this->assertTrue($user->can('manage-publishing'));
        $this->assertFalse($user->can('edit-content'));
        $this->assertFalse($user->can('approve-content'));
        $this->actingAs($user)->get(route('ideas'))->assertForbidden();
    }

    public function test_gate_table(): void
    {
        $matrix = [
            //                   owner  editor reviewer publisher
            'manage-users' => [true, false, false, false],
            'manage-settings' => [true, false, false, false],
            'edit-content' => [true, true, false, false],
            'delete-content' => [true, false, false, false],
            'approve-script' => [true, false, false, false],
            'manage-brand' => [true, false, false, false],
            'perform-qc' => [true, false, true, false],
            'approve-content' => [true, false, false, false],
            'manage-publishing' => [true, false, false, true],
            'manage-analytics' => [true, false, false, true],
            'view-activity-log' => [true, false, false, false],
        ];
        $users = array_map(fn ($r) => $this->userWithRole($r), ['owner', 'editor', 'reviewer', 'publisher']);

        foreach ($matrix as $gate => $expected) {
            foreach ($users as $i => $user) {
                $this->assertSame($expected[$i], $user->can($gate), "Gate {$gate} untuk {$user->roles->first()->slug}");
            }
        }
    }

    public function test_upload_endpoints_are_forbidden_before_validation_for_wrong_roles(): void
    {
        foreach (['reviewer', 'publisher'] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->post(route('assets.store'))->assertForbidden();
            $this->actingAs($user)->post(route('brand.store'))->assertForbidden();
        }

        $this->actingAs($this->userWithRole('editor'))->post(route('brand.store'))->assertForbidden();
        $this->actingAs($this->userWithRole('editor'))->post(route('assets.store'))->assertSessionHasErrors();
    }

    public function test_livewire_actions_enforce_gates_not_just_the_ui(): void
    {
        $content = $this->makeContent();
        $reviewer = $this->userWithRole('reviewer');
        $editor = $this->userWithRole('editor');

        Livewire::actingAs($reviewer)->test(ContentShow::class, ['content' => $content])->call('save')->assertForbidden();
        Livewire::actingAs($editor)->test(ContentShow::class, ['content' => $content])->call('delete')->assertForbidden();
        $this->assertNotNull(\App\Models\Content::find($content->id));

        Livewire::actingAs($this->userWithRole('owner'))->test(ContentShow::class, ['content' => $content])->call('delete');
        $this->assertSoftDeleted('contents', ['id' => $content->id]);
    }

    public function test_user_manager_actions_are_owner_only(): void
    {
        $editor = $this->userWithRole('editor');

        Livewire::actingAs($editor)->test(\App\Livewire\Settings\UserManager::class)
            ->set('name', 'Penyusup')->set('email', 'x@example.test')->set('password', 'Sandi12345678Aa')->set('roles', ['owner'])
            ->call('save')->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
    }
}
