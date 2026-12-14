<?php

/*
|--------------------------------------------------------------------------
| المجدول (Laravel Scheduler)
|--------------------------------------------------------------------------
| يتطلب على الخادم مهمة Cron واحدة تعمل كل دقيقة:
|   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
| للتجربة محلياً: php artisan schedule:work
| لعرض الجدول: php artisan schedule:list
*/

use App\Tracker\Settings;
use Illuminate\Support\Facades\Schedule;

// تذكير التحديث اليومي — كل دقيقة يتحقق إن كان الوقت = remind_daily_update_time
Schedule::command('tracker:remind-updates')->everyMinute()
    ->when(fn () => Settings::get('remind_daily_update') && now()->format('H:i') === Settings::get('remind_daily_update_time'));

// تذكير المهام المتبقية والقريبة من التسليم — يومياً 09:00
Schedule::command('tracker:remind-tasks')->dailyAt('09:00')->when(fn () => (bool) Settings::get('remind_pending_tasks'));

// فحص دوري: المهام التي تأخرت اليوم + تنبيه الإدارة — يومياً 00:10
Schedule::command('tracker:daily-check')->dailyAt('00:10');

// تنظيف التوكنات المنتهية
Schedule::command('sanctum:prune-expired --hours=24')->daily();
