<?php

namespace Tests\Feature;

use App\Livewire\Contents\ContentShow;
use App\Livewire\Settings\CategoryManager;
use App\Livewire\Settings\UserManager;
use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\BuildsStudioData;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use BuildsStudioData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_content_form_rejects_bad_input(): void
    {
        $owner = $this->userWithRole('owner');
        $content = $this->makeContent('Valid', as: $owner);

        $cases = [
            ['form.title', '', 'required'],
            ['form.title', str_repeat('a', 201), 'max'],
            ['form.category_id', '99999', 'exists'],
            ['form.category_id', '', 'required'],
            ['form.target_platform', 'myspace', null],
            ['form.priority', '9', null],
            ['form.target_duration', '0', 'min'],
            ['form.target_duration', '601', 'max'],
            ['form.target_duration', 'abc', 'integer'],
            ['form.description', str_repeat('a', 5001), 'max'],
            ['form.deadline_at', 'bukan tanggal', 'date'],
        ];

        foreach ($cases as [$field, $value, $rule]) {
            $test = Livewire::actingAs($owner)->test(ContentShow::class, ['content' => $content])->set($field, $value)->call('save');
            $rule ? $test->assertHasErrors([$field => $rule]) : $test->assertHasErrors($field);
        }

        $this->assertSame('Valid', $content->fresh()->title);
    }

    public function test_content_form_accepts_boundary_values(): void
    {
        $owner = $this->userWithRole('owner');
        $content = $this->makeContent('Batas', as: $owner);

        Livewire::actingAs($owner)->test(ContentShow::class, ['content' => $content])
            ->set('form.title', str_repeat('a', 200))->set('form.target_duration', '600')->set('form.description', str_repeat('b', 5000))
            ->call('save')->assertHasNoErrors();

        $this->assertSame(600, $content->fresh()->target_duration);
    }

    public function test_user_form_rules(): void
    {
        $owner = $this->userWithRole('owner');
        $taken = $this->userWithRole('editor');

        $bad = [
            ['password', 'pendek1A'],
            ['password', 'semuahurufkecil123'],
            ['password', 'TanpaAngkaSamaSekali'],
            ['email', 'bukan-email'],
            ['email', $taken->email],
            ['name', ''],
        ];

        foreach ($bad as [$field, $value]) {
            $test = Livewire::actingAs($owner)->test(UserManager::class)
                ->set('name', 'Orang Baru')->set('email', 'baru@example.test')->set('password', 'Sandi12345678Aa')->set('roles', ['editor'])
                ->set($field, $value)->call('save');
            $test->assertHasErrors($field);
        }

        Livewire::actingAs($owner)->test(UserManager::class)
            ->set('name', 'Orang Baru')->set('email', 'baru@example.test')->set('password', 'Sandi12345678Aa')->set('roles', [])->call('save')
            ->assertHasErrors('roles');
        Livewire::actingAs($owner)->test(UserManager::class)
            ->set('name', 'Orang Baru')->set('email', 'baru@example.test')->set('password', 'Sandi12345678Aa')->set('roles', ['superadmin'])->call('save')
            ->assertHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['email' => 'baru@example.test']);
    }

    public function test_category_name_must_be_present_and_unique(): void
    {
        $owner = $this->userWithRole('owner');
        $existing = Category::firstOrFail();

        Livewire::actingAs($owner)->test(CategoryManager::class)->set('name', '')->call('save')->assertHasErrors('name');
        Livewire::actingAs($owner)->test(CategoryManager::class)->set('name', $existing->name)->call('save')->assertHasErrors('name');
        Livewire::actingAs($owner)->test(CategoryManager::class)->set('name', str_repeat('a', 101))->call('save')->assertHasErrors('name');
    }

    public function test_login_requires_valid_credentials_and_is_rate_limited(): void
    {
        $user = $this->userWithRole('owner');

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors();
        $this->assertGuest();

        for ($i = 0; $i < 6; $i++) {
            $last = $this->post('/login', ['email' => $user->email, 'password' => 'salah'.$i]);
        }

        $last->assertStatus(429);
    }

    public function test_upload_requests_validate_category_and_content(): void
    {
        $editor = $this->userWithRole('editor');
        $content = $this->makeContent('Upload', as: $editor);
        $this->actingAs($editor);

        $file = \Illuminate\Http\UploadedFile::fake()->create('a.mp3', 10, 'audio/mpeg');

        $this->post(route('assets.store'), ['content_code' => 'KDP-0000-0000', 'category' => 'voice_over', 'file' => $file])->assertSessionHasErrors();
        $this->post(route('assets.store'), ['content_code' => $content->content_code, 'category' => 'bukan_kategori', 'file' => $file])->assertSessionHasErrors();
        $this->post(route('assets.store'), ['content_code' => $content->content_code, 'category' => 'voice_over'])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('content_assets', 0);
    }
}
