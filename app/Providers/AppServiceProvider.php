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

        if (!app()->runningInConsole() || env('APP_ENV') === 'production') {
        URL::forceScheme('https');
    }
        //
    }
}
