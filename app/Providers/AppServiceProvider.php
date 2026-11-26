<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Services\CompanyService;

class AppServiceProvider extends ServiceProvider
{
    public const HOME = '/main';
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
        View::composer('reports._header', function ($view) {
            $view->with(
                'company',
                app(CompanyService::class)->getInformation()
            );
        });
    }


}
