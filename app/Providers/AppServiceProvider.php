<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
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
        // Pagination tampil benar di AdminLTE (Bootstrap 5)
        Paginator::useBootstrapFive();

        // Tanggal berbahasa Indonesia (->translatedFormat('d M Y'))
        Carbon::setLocale('id');

        // @rupiah($angka) => Rp 250.000
        Blade::directive('rupiah', fn ($expr) => "<?php echo 'Rp ' . number_format((int) ($expr), 0, ',', '.'); ?>");
    }
}
