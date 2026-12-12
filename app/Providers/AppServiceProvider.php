<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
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
        Paginator::defaultView('pagination::editorial');

        // Proxy bisa menulis ulang header Host ke IP internal, sehingga URL
        // menunjuk alamat yang tidak bisa dibuka browser. FORCE_ROOT_URL dan
        // FORCE_HTTPS hanya dipakai di lingkungan tes.
        if ($root = config('app.force_root_url')) {
            URL::forceRootUrl(rtrim($root, '/'));
        }

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }
    }
}
