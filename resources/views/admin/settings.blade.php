{{--
    إعدادات النظام — نموذج واحد مقسم لتبويبات (Alpine: tab).
    الحفظ: Admin\SettingsController@update ⇒ App\Tracker\Settings::set()
    $s = كل الإعدادات الحالية (افتراضي + محفوظ).
--}}
@extends('layouts.app')
@section('title', 'إعدادات النظام')
@section('content')
<x-page-header title="إعدادات النظام" description="تخصيص الدوام والحضور والإشعارات والملفات" />
@php
    $tabs = ['general' => 'عام', 'attendance' => 'الدوام والحضور', 'notifications' => 'الإشعارات والبريد', 'whatsapp' => 'واتساب', 'reminders' => 'التذكيرات', 'files' => 'الجلسة والملفات'];
    $chk = fn ($k) => ! empty($s[$k]) ? 'checked' : '';
@endphp
<form method="POST" action="{{ route('admin.settings.update') }}" x-data="{ tab: location.hash ? location.hash.slice(1) : 'general' }" class="grid gap-6 lg:grid-cols-[220px_1fr]">
    @csrf
    <nav class="grid gap-1 content-start">
        @foreach ($tabs as $k => $l)
            <button type="button" @click="tab = '{{ $k }}'; history.replaceState(null, '', '#{{ $k }}')" class="side-link h-9" :class="tab === '{{ $k }}' && 'side-link-active'">{{ $l }}</button>
        @endforeach
    </nav>
    <div class="card">
        <div class="card-content grid gap-6">
            <section x-show="tab === 'general'" class="grid gap-5">
                <x-field label="اسم النظام" name="system_name"><input name="system_name" class="input" value="{{ $s['system_name'] }}"></x-field>
                <x-field label="رصيد الإجازة السنوية الافتراضي (يوم)" name="annual_leave_days" hint="يُطبق على الأرصدة الجديدة فقط"><input type="number" name="annual_leave_days" class="input" value="{{ $s['annual_leave_days'] }}"></x-field>
                <label class="label font-normal"><input type="checkbox" name="intro_enabled" value="1" class="checkbox" {{ $chk('intro_enabled') }}> عرض شاشة الدخول المتحركة عند فتح النظام (مرة واحدة لكل جلسة)</label>
                <label class="label font-normal"><input type="checkbox" name="daily_update_require_plan" value="1" class="checkbox" {{ $chk('daily_update_require_plan') }}> جعل "خطة الغد" إلزامية في التحديث اليومي</label>
            </section>

            <section x-show="tab === 'attendance'" x-cloak class="grid gap-5">
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-field label="بداية الفترة الصباحية" name="morning_start"><input type="time" name="morning_start" class="input" value="{{ $s['morning_start'] }}"></x-field>
                    <x-field label="نهاية الفترة الصباحية" name="morning_end"><input type="time" name="morning_end" class="input" value="{{ $s['morning_end'] }}"></x-field>
                    <x-field label="بداية الفترة المسائية" name="evening_start"><input type="time" name="evening_start" class="input" value="{{ $s['evening_start'] }}"></x-field>
                    <x-field label="نهاية الفترة المسائية" name="evening_end"><input type="time" name="evening_end" class="input" value="{{ $s['evening_end'] }}"></x-field>
                    <x-field label="ساعات العمل المطلوبة يومياً" name="required_hours"><input type="number" step="0.5" name="required_hours" class="input" value="{{ $s['required_hours'] }}"></x-field>
                    <x-field label="فترة السماح بالتأخير (دقيقة)" name="grace_minutes"><input type="number" name="grace_minutes" class="input" value="{{ $s['grace_minutes'] }}"></x-field>
                </div>
                <x-field label="أيام العمل الرسمية" name="work_days">
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Tracker\WorkCalendar::DAY_NAMES as $d => $name)
                            <label class="label font-normal rounded-md border px-3 h-9"><input type="checkbox" name="work_days[]" value="{{ $d }}" class="checkbox" @checked(in_array($d, (array) $s['work_days']))> {{ $name }}</label>
                        @endforeach
                    </div>
                </x-field>
                <div class="rounded-lg border p-4 grid gap-4">
                    <label class="label"><input type="checkbox" name="geo_enabled" value="1" class="checkbox" {{ $chk('geo_enabled') }}> تفعيل التحقق من الموقع الجغرافي (GPS)</label>
                    <div class="grid sm:grid-cols-3 gap-4">
                        <x-field label="خط العرض (Latitude)" name="office_lat"><input name="office_lat" class="input" dir="ltr" value="{{ $s['office_lat'] }}"></x-field>
                        <x-field label="خط الطول (Longitude)" name="office_lng"><input name="office_lng" class="input" dir="ltr" value="{{ $s['office_lng'] }}"></x-field>
                        <x-field label="نصف القطر المسموح (متر)" name="geo_radius"><input type="number" name="geo_radius" class="input" value="{{ $s['geo_radius'] }}"></x-field>
                    </div>
                    <p class="text-xs text-muted-foreground">احصل على الإحداثيات من خرائط Google: اضغط مطولاً على موقع المنشأة وانسخ الرقمين. المتصفح لا يعطي الموقع إلا عبر HTTPS.</p>
                </div>
                <div class="rounded-lg border p-4 grid gap-4">
                    <label class="label"><input type="checkbox" name="ip_restriction_enabled" value="1" class="checkbox" {{ $chk('ip_restriction_enabled') }}> تقييد تسجيل الحضور بعناوين IP معتمدة</label>
                    <x-field label="العناوين المسموحة (عنوان في كل سطر، يدعم * مثل 192.168.1.*)" name="allowed_ips" :hint="'عنوانك الحالي: ' . request()->ip()"><textarea name="allowed_ips" class="textarea" dir="ltr">{{ implode("\n", (array) $s['allowed_ips']) }}</textarea></x-field>
                </div>
            </section>

            <section x-show="tab === 'notifications'" x-cloak class="grid gap-5">
                <label class="label font-normal"><input type="checkbox" name="notify_email_enabled" value="1" class="checkbox" {{ $chk('notify_email_enabled') }}> إرسال التنبيهات بالبريد الإلكتروني (المهام، الردود، الطلبات، التذكيرات)</label>
                <label class="label font-normal"><input type="checkbox" name="send_credentials_email" value="1" class="checkbox" {{ $chk('send_credentials_email') }}> السماح بإرسال بيانات الدخول للموظف الجديد بالبريد</label>
                <div class="rounded-lg bg-muted p-4 text-sm grid gap-1">
                    <p class="font-medium">خادم البريد (SMTP)</p>
                    <p class="text-muted-foreground">يُضبط في ملف <code class="kbd" dir="ltr">.env</code>: MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS — المشغّل الحالي: <code class="kbd" dir="ltr">{{ config('mail.default') }}</code></p>
                </div>
                <button type="submit" form="test-mail" class="btn btn-outline justify-self-start">إرسال رسالة تجريبية لبريدي</button>
            </section>

            <section x-show="tab === 'whatsapp'" x-cloak class="grid gap-5">
                <label class="label"><input type="checkbox" name="whatsapp_enabled" value="1" class="checkbox" {{ $chk('whatsapp_enabled') }}> تفعيل إشعارات واتساب للإدارة (WhatsApp Business Cloud API)</label>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-field label="Access Token" name="whatsapp_token" :hint="$s['whatsapp_token'] ? 'محفوظ ✓ — اتركه فارغاً لعدم التغيير' : 'غير محفوظ'"><input type="password" name="whatsapp_token" class="input" dir="ltr" autocomplete="off"></x-field>
                    <x-field label="Phone Number ID" name="whatsapp_phone_id"><input name="whatsapp_phone_id" class="input" dir="ltr" value="{{ $s['whatsapp_phone_id'] }}"></x-field>
                    <x-field label="رقم الإدارة (دولي بدون +)" name="whatsapp_admin_number"><input name="whatsapp_admin_number" class="input" dir="ltr" value="{{ $s['whatsapp_admin_number'] }}" placeholder="9665XXXXXXXX"></x-field>
                    <x-field label="اسم القالب المعتمد" name="whatsapp_template" hint="قالب معتمد من Meta يحتوي متغيراً واحداً في النص"><input name="whatsapp_template" class="input" dir="ltr" value="{{ $s['whatsapp_template'] }}"></x-field>
                    <x-field label="لغة القالب" name="whatsapp_lang"><input name="whatsapp_lang" class="input" dir="ltr" value="{{ $s['whatsapp_lang'] }}"></x-field>
                </div>
            </section>

            <section x-show="tab === 'reminders'" x-cloak class="grid gap-5">
                <label class="label font-normal"><input type="checkbox" name="remind_daily_update" value="1" class="checkbox" {{ $chk('remind_daily_update') }}> تذكير الموظفين بإرسال التحديث اليومي</label>
                <x-field label="وقت التذكير" name="remind_daily_update_time"><input type="time" name="remind_daily_update_time" class="input w-40" value="{{ $s['remind_daily_update_time'] }}"></x-field>
                <label class="label font-normal"><input type="checkbox" name="remind_pending_tasks" value="1" class="checkbox" {{ $chk('remind_pending_tasks') }}> تذكير يومي بالمهام المتبقية والمتأخرة</label>
                <x-field label="التنبيه قبل موعد التسليم بـ (يوم)" name="task_due_alert_days"><input type="number" name="task_due_alert_days" class="input w-40" value="{{ $s['task_due_alert_days'] }}"></x-field>
                <div class="rounded-lg bg-muted p-4 text-sm text-muted-foreground">تعمل التذكيرات عبر Laravel Scheduler. على الخادم أضف مهمة Cron:<br><code class="kbd mt-2" dir="ltr">* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1</code></div>
            </section>

            <section x-show="tab === 'files'" x-cloak class="grid gap-5">
                <x-field label="مدة جلسة الموظف عند عدم النشاط (دقيقة)" name="employee_session_minutes"><input type="number" name="employee_session_minutes" class="input w-40" value="{{ $s['employee_session_minutes'] }}"></x-field>
                <x-field label="الحد الأقصى لحجم الملف المرفوع (ميجابايت)" name="max_upload_mb" hint="يجب ألا يتجاوز upload_max_filesize و post_max_size في php.ini"><input type="number" name="max_upload_mb" class="input w-40" value="{{ $s['max_upload_mb'] }}"></x-field>
            </section>
        </div>
        <div class="card-footer justify-end border-t pt-6"><button class="btn btn-default"><x-icon name="check" /> حفظ الإعدادات</button></div>
    </div>
</form>
<form id="test-mail" method="POST" action="{{ route('admin.settings.test-mail') }}">@csrf</form>
@endsection
