<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // أسماء الأيام والشهور و diffForHumans بالعربية
        Carbon::setLocale('ar');

        // ترقيم الصفحات بتنسيق Tailwind
        Paginator::useTailwind();

        // في الإنتاج: إجبار الروابط على HTTPS (ضروري لعمل GPS في المتصفح)
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
