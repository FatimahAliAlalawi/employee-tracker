{{-- قالب البريد العام (App\Mail\TrackerMail) --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<body style="margin:0;background:#f5f5f5;font-family:Tahoma,Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 12px;"><tr><td align="center">
    <table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border:1px solid #e5e5e5;border-radius:12px;padding:32px;text-align:right;">
        {{-- الشعار يُحمَّل من APP_URL: يظهر في البريد فقط إذا كان الموقع منشوراً على الإنترنت --}}
        <tr><td style="padding-bottom:16px;"><img src="{{ asset('images/brand/logo-full.png') }}" alt="معهد الرواد" height="64" style="height:64px;width:auto;"></td></tr>
        <tr><td style="font-size:13px;color:#737373;padding-bottom:8px;">{{ \App\Tracker\Settings::get('system_name') }}</td></tr>
        <tr><td style="font-size:20px;font-weight:bold;color:#0a0a0a;padding-bottom:16px;">{{ $subjectLine }}</td></tr>
        <tr><td style="font-size:15px;line-height:1.8;color:#262626;white-space:pre-line;">{{ $body }}</td></tr>
        @if ($url)
            <tr><td style="padding-top:24px;"><a href="{{ $url }}" style="background:#171717;color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;font-size:14px;display:inline-block;">فتح النظام</a></td></tr>
        @endif
    </table>
</td></tr></table>
</body>
</html>
