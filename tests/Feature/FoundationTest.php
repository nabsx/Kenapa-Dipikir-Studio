<?php

namespace Tests\Feature;

use App\Livewire\Settings\CategoryManager;
use App\Livewire\Settings\UserManager;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_active_user_can_log_in(): void
    {
        $user = $this->userWithRole('owner');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = $this->userWithRole('editor');
        $user->forceFill(['is_active' => false])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_only_owner_can_open_settings(): void
    {
        foreach (['editor', 'reviewer', 'publisher'] as $role) {
            $this->actingAs($this->userWithRole($role))->get('/settings/users')->assertForbidden();
        }

        $this->actingAs($this->userWithRole('owner'))->get('/settings/users')->assertOk();
    }

    public function test_last_owner_cannot_be_deactivated(): void
    {
        $owner = $this->userWithRole('owner');

        Livewire::actingAs($owner)->test(UserManager::class)
            ->call('edit', $owner->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('roles');

        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_owner_can_create_category(): void
    {
        Livewire::actingAs($this->userWithRole('owner'))->test(CategoryManager::class)
            ->set('name', 'Science Facts')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas(Category::class, ['slug' => 'science-facts']);
    }
}
