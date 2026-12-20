<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Livewire\Production\ProductionBoard;
use App\Livewire\Quality\QcQueue;
use App\Models\Content;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\BuildsStudioData;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use BuildsStudioData, RefreshDatabase;

    private const XSS = '<script>alert(1)</script><img src=x onerror=alert(2)>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');

        $this->actingAs($this->userWithRole('owner'))->get(route('dashboard'))->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_user_supplied_text_is_escaped_on_every_listing(): void
    {
        $owner = $this->userWithRole('owner');
        $content = $this->makeContent(self::XSS, ContentStatus::ReadyForQc, $owner);
        $content->forceFill(['description' => self::XSS, 'hook' => self::XSS])->save();

        $pages = [
            route('contents.index'), route('production'), route('quality.index'), route('dashboard'),
            route('contents.show', ['content' => $content, 'tab' => 'overview']),
            route('contents.show', ['content' => $content, 'tab' => 'activity']),
            route('contents.show', ['content' => $content, 'tab' => 'qc']),
            route('contents.show', ['content' => $content, 'tab' => 'approval']),
            route('contents.show', ['content' => $content, 'tab' => 'script']),
            route('activity-log.index'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($owner)->get($url)->assertOk()
                ->assertDontSee('<script>alert(1)</script>', false)
                ->assertDontSee('<img src=x onerror=alert(2)>', false);
        }

        $this->actingAs($owner)->get(route('contents.show', $content))->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        Livewire::actingAs($owner)->test(QcQueue::class)->assertDontSee('<img src=x onerror=alert(2)>', false);
        Livewire::actingAs($owner)->test(ProductionBoard::class)->assertDontSee('<img src=x onerror=alert(2)>', false);
    }

    /** Regresi: label tag TTS pernah tampil sebagai &lt;short pause&gt; karena di-escape dua kali. */
    public function test_script_editor_label_is_escaped_exactly_once(): void
    {
        $owner = $this->userWithRole('owner');
        $content = $this->makeContent('Naskah', as: $owner);

        $this->actingAs($owner)->get(route('contents.show', ['content' => $content, 'tab' => 'script']))->assertOk()
            ->assertSee('tag TTS seperti &lt;short pause&gt; tetap disimpan', false)
            ->assertDontSee('&amp;lt;', false);
    }

    public function test_passwords_are_hashed_and_users_cannot_mass_assign_privileges(): void
    {
        $user = User::create(['name' => 'Uji', 'email' => 'uji@example.test', 'password' => 'Sandi12345678Aa', 'is_active' => false]);

        $this->assertNotSame('Sandi12345678Aa', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('Sandi12345678Aa', $user->getRawOriginal('password')));
        $this->assertTrue($user->fresh()->is_active, 'is_active tidak boleh bisa diisi lewat mass assignment');
        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_no_model_disables_mass_assignment_protection(): void
    {
        foreach (glob(base_path('app/Models/*.php')) as $file) {
            $source = file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression('/\$guarded\s*=\s*\[\s*\]/', $source, basename($file).' memakai $guarded = []');
            $this->assertStringContainsString('$fillable', $source, basename($file).' tidak mendefinisikan $fillable');
        }
    }

    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }

    public function test_csrf_is_required_outside_the_test_bypass(): void
    {
        $this->assertTrue(in_array('web', array_keys(app('router')->getMiddlewareGroups()), true));

        $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => in_array('POST', $r->methods(), true) && ! str_starts_with($r->uri(), 'livewire'));
        $this->assertGreaterThan(0, $routes->count());

        foreach ($routes as $route) {
            $this->assertContains('web', $route->gatherMiddleware(), "POST /{$route->uri()} tidak di grup web (tanpa CSRF)");
        }
    }

    public function test_private_files_are_not_reachable_by_guessing_storage_paths(): void
    {
        $content = $this->makeContent();
        $asset = $this->makeAsset($content);

        $this->get('/storage/'.$asset->file_path)->assertNotFound();
        $this->get('/'.$asset->file_path)->assertNotFound();
        $this->assertNotSame('public', $asset->disk);
    }

    public function test_deleted_content_is_not_reachable(): void
    {
        $owner = $this->userWithRole('owner');
        $content = $this->makeContent('Hilang', as: $owner);
        $content->delete();

        $this->actingAs($owner)->get(route('contents.show', $content->id))->assertNotFound();
        $this->assertNull(Content::find($content->id));
    }
}
