<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        // Hanya paksakan HTTPS jika tidak berjalan di localhost/127.0.0.1
        // (Bermanfaat jika diakses lewat ngrok, tapi tidak merusak local serve)
        $host = request()->getHost();
        if ($host !== 'localhost' && $host !== '127.0.0.1') {
            URL::forceScheme('https');
        }
    }
}
