<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * نسخة الإنتاج: لا تحتوي أي بيانات تجريبية.
 * لإنشاء حساب مدير النظام الأول استخدم:  php artisan tracker:create-admin
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('لا توجد بيانات تلقائية في نسخة الإنتاج. أنشئ المدير بـ: php artisan tracker:create-admin');
    }
}
