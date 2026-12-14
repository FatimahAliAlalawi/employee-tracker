<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Tracker\Audit;
use App\Tracker\Notifier;
use App\Tracker\Settings;
use Illuminate\Http\Request;

/**
 * إعدادات النظام (القيم الافتراضية في App\Tracker\Settings::DEFAULTS).
 * الحقول المنطقية (checkbox) غير المرسلة تُحفظ false.
 * whatsapp_token لا يُستبدل إذا تُرك الحقل فارغاً (حتى لا يُمسح بالخطأ).
 */
class SettingsController extends Controller
{
    private const BOOLEANS = ['intro_enabled', 'geo_enabled', 'ip_restriction_enabled', 'notify_email_enabled', 'send_credentials_email', 'whatsapp_enabled', 'remind_daily_update', 'remind_pending_tasks', 'daily_update_require_plan'];

    public function index()
    {
        return view('admin.settings', ['s' => Settings::all()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'system_name' => 'required|string|max:120',
            'morning_start' => 'required|date_format:H:i',
            'morning_end' => 'required|date_format:H:i|after:morning_start',
            'evening_start' => 'required|date_format:H:i',
            'evening_end' => 'required|date_format:H:i|after:evening_start',
            'required_hours' => 'required|numeric|min:1|max:16',
            'grace_minutes' => 'required|integer|min:0|max:180',
            'work_days' => 'required|array|min:1',
            'work_days.*' => 'integer|between:0,6',
            'office_lat' => 'required|numeric|between:-90,90',
            'office_lng' => 'required|numeric|between:-180,180',
            'geo_radius' => 'required|integer|min:10|max:100000',
            'allowed_ips' => 'nullable|string|max:2000',
            'whatsapp_token' => 'nullable|string|max:1000',
            'whatsapp_phone_id' => 'nullable|string|max:60',
            'whatsapp_admin_number' => 'nullable|string|max:30',
            'whatsapp_template' => 'nullable|string|max:100',
            'whatsapp_lang' => 'nullable|string|max:10',
            'remind_daily_update_time' => 'required|date_format:H:i',
            'task_due_alert_days' => 'required|integer|min:0|max:30',
            'employee_session_minutes' => 'required|integer|min:5|max:1440',
            'max_upload_mb' => 'required|integer|min:1|max:100',
            'annual_leave_days' => 'required|integer|min:0|max:120',
        ]);

        $data['work_days'] = array_map('intval', $data['work_days']);
        $data['allowed_ips'] = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', (string) ($data['allowed_ips'] ?? '')))));
        foreach (self::BOOLEANS as $b) {
            $data[$b] = $request->boolean($b);
        }
        if (blank($data['whatsapp_token'])) {
            unset($data['whatsapp_token']);
        }

        Settings::set($data);
        Audit::log('settings.updated', null, 'تحديث إعدادات النظام', ['keys' => array_keys($data)]);

        return back()->with('success', 'تم حفظ الإعدادات');
    }

    public function testMail(Request $request)
    {
        Notifier::mail($request->user(), 'رسالة تجريبية', 'إذا وصلتك هذه الرسالة فإعدادات البريد تعمل بشكل صحيح.');

        return back()->with('success', 'تم إرسال رسالة تجريبية إلى ' . $request->user()->email . ' (إن لم تصل راجع storage/logs/laravel.log)');
    }
}
