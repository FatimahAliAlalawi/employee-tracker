<?php

namespace App\Tracker;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * مستودع إعدادات النظام.
 *
 * - كل الإعدادات محفوظة في جدول settings (مفتاح => قيمة JSON).
 * - القيم الافتراضية في DEFAULTS تُستخدم إذا لم يُحفظ المفتاح بعد.
 * - تُخزَّن كل الإعدادات في الكاش (مفتاح tracker.settings) وتُمسح عند الحفظ.
 *   إذا عدّلت جدول settings يدوياً من قاعدة البيانات نفّذ: php artisan cache:clear
 */
class Settings
{
    public const DEFAULTS = [
        // عام
        'system_name' => 'نظام متابعة الموظفين والمهام',
        'intro_enabled' => true, // شاشة الدخول المتحركة (components/splash.blade.php)
        // الدوام
        'morning_start' => '08:00',
        'morning_end' => '14:00',
        'evening_start' => '16:00',
        'evening_end' => '21:00',
        'required_hours' => 6,
        'grace_minutes' => 15,
        'work_days' => [0, 1, 2, 3, 4], // 0=الأحد ... 6=السبت (ترقيم Carbon)
        // الحضور الجغرافي
        'geo_enabled' => false,
        'office_lat' => 24.7136,
        'office_lng' => 46.6753,
        'geo_radius' => 200, // متر
        'ip_restriction_enabled' => false,
        'allowed_ips' => [],
        // الإشعارات
        'notify_email_enabled' => false,
        'send_credentials_email' => true,
        'whatsapp_enabled' => false,
        'whatsapp_token' => '',
        'whatsapp_phone_id' => '',
        'whatsapp_admin_number' => '',
        'whatsapp_template' => 'admin_alert',
        'whatsapp_lang' => 'ar',
        // التذكيرات
        'remind_daily_update' => true,
        'remind_daily_update_time' => '13:00',
        'remind_pending_tasks' => true,
        'task_due_alert_days' => 1,
        // الجلسة والملفات
        'employee_session_minutes' => 120,
        'max_upload_mb' => 10,
        // التحديث اليومي
        'daily_update_require_plan' => true,
        // الإجازات
        'annual_leave_days' => 30,
    ];

    /** يقرأ كل الإعدادات (افتراضي + محفوظ) */
    public static function all(): array
    {
        return Cache::rememberForever('tracker.settings', function () {
            $saved = Schema::hasTable('settings')
                ? Setting::query()->pluck('value', 'key')->toArray()
                : [];

            return array_merge(self::DEFAULTS, $saved);
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    /** يحفظ مجموعة مفاتيح ويمسح الكاش */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('tracker.settings');
    }
}
