<?php

namespace App\Providers;

use App\Models\SiteSetting;
use App\Support\ContactLinks;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        View::composer(['layouts.public', 'site.*'], function ($view): void {
            $site = SiteSetting::query()->pluck('value', 'key')->all();

            $view->with([
                'site' => $site,
                'contactLinks' => [
                    'tel' => ContactLinks::tel($site['phone'] ?? null),
                    'whatsapp' => ContactLinks::whatsapp($site['whatsapp'] ?? $site['phone'] ?? null),
                    'viber' => ContactLinks::viber($site['viber'] ?? $site['phone'] ?? null),
                    'mapEmbed' => ContactLinks::siteMapEmbed($site),
                ],
            ]);
        });
    }
}
