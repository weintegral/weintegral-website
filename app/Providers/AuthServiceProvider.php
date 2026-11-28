<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AccessControl;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Permission keys work with `can:` middleware, policies, @can and
        // $user->can(). See AccessControl::authorize for the rules.
        Gate::before(fn (User $user, string $ability) => $this->app->make(AccessControl::class)->authorize($user, $ability));
    }
}
