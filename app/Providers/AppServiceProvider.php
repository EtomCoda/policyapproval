<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot():void
    {
        // Single resources serialize at the top level (no `data.` wrapper),
        // matching the shape the clients have always consumed. Paginated
        // collections still return Laravel's {data, links, meta} envelope.
        JsonResource::withoutWrapping();

        // Force HTTPS only in production. Doing this on every web request
        // (the previous condition) also forced https:// URLs on local http
        // servers, which breaks absolute asset URLs — e.g. Swagger UI's
        // /docs/asset/*.js files fail to load on http://localhost.
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
        //
    }
}
