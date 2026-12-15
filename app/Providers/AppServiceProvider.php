<?php

namespace App\Providers;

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

        // Agar middleware juga berlaku pada request lanjutan Livewire.
        Livewire::addPersistentMiddleware([EnsureUserIsActive::class, EnsureRole::class]);
    }
}
