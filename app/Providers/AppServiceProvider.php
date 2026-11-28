<?php

namespace App\Providers;

use App\Services\ContactInfo;
use App\Services\SiteContent;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if ($this->app->environment('local')) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Every page shares the site chrome (header, footer), so it needs the
        // same contact details and service list regardless of controller.
        View::composer('*', function ($view) {
            $contact = $this->app->make(ContactInfo::class);
            $view->with([
                'site' => $this->app->make(SiteContent::class),
                'siteEmail' => $contact->getAdminEmailId(),
                'sitePhone' => $contact->getPhoneNumber(),
            ]);
        });
    }
}
