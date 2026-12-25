<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('manage-users', fn (User $user) => $user->hasRole(UserRole::Admin));
        Gate::define('curate-catalog', fn (User $user) => $user->hasRole(UserRole::Admin, UserRole::Curator));
        Gate::define('inspect-units', fn (User $user) => $user->hasRole(UserRole::Admin, UserRole::Inspector));
        Gate::define('request-inspection', fn (User $user) => $user->hasRole(UserRole::Admin, UserRole::Buyer));
    }
}
