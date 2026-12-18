<?php

namespace App\Providers;

use App\Enums\RoleName;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers());

        Gate::define('manage-users', fn (User $user) => $user->isOwner());
        Gate::define('manage-settings', fn (User $user) => $user->isOwner());
        Gate::define('edit-content', fn (User $user) => $user->hasRole(RoleName::Owner, RoleName::Editor));
        Gate::define('delete-content', fn (User $user) => $user->isOwner());
        Gate::define('approve-script', fn (User $user) => $user->isOwner());
        Gate::define('manage-brand', fn (User $user) => $user->isOwner());
        Gate::define('perform-qc', fn (User $user) => $user->hasRole(RoleName::Owner, RoleName::Reviewer));
        Gate::define('approve-content', fn (User $user) => $user->isOwner());
        Gate::define('manage-publishing', fn (User $user) => $user->hasRole(RoleName::Owner, RoleName::Publisher));
        Gate::define('manage-analytics', fn (User $user) => $user->hasRole(RoleName::Owner, RoleName::Publisher));
        Gate::define('view-activity-log', fn (User $user) => $user->isOwner());

        // Agar middleware juga berlaku pada request lanjutan Livewire.
        Livewire::addPersistentMiddleware([EnsureUserIsActive::class, EnsureRole::class]);
    }
}
