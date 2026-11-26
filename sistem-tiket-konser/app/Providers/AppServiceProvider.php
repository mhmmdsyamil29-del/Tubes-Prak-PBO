<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $timezone = config('ticketing.timezone');

        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);

        $this->app->setLocale('id');

        Paginator::useBootstrapFive();

        // Pemakaian di Blade: @rupiah($harga)
        Blade::directive('rupiah', fn (string $expression) => "<?php echo 'Rp '.number_format((int) ({$expression}), 0, ',', '.'); ?>");
    }
}
