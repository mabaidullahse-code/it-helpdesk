<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(Role::class, RolePolicy::class);

        Gate::before(function ($user, string $ability, array $arguments = []) {
            if ($ability === 'delete' && isset($arguments[0]) && $arguments[0] instanceof Role) {
                if (in_array($arguments[0]->name, RolePolicy::PROTECTED_ROLES, true)) {
                    return false;
                }
            }

            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return true;
            }
        });
    }
}
