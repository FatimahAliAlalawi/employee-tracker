{{-- صفحة تسجيل الدخول (shadcn login-02 مبسطة) --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول · {{ \App\Tracker\Settings::get('system_name') }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <script>if (localStorage.theme === 'dark') document.documentElement.classList.add('dark')</script>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-svh bg-muted flex items-center justify-center p-6">
<x-splash />
<div class="w-full max-w-sm grid gap-6">
    {{-- الشعار الكامل (عربي + إنجليزي). في الوضع الداكن يوضع على خلفية بيضاء لأن نصه نيلي غامق --}}
    <div class="grid justify-items-center gap-3">
        <img src="{{ asset('images/brand/logo-full.png') }}" alt="معهد الرواد الوطنية العالي للتدريب" class="h-28 w-auto dark:bg-white dark:rounded-xl dark:p-3">
        <p class="text-sm font-medium text-muted-foreground">{{ \App\Tracker\Settings::get('system_name') }}</p>
    </div>
    <div class="card">
        <div class="card-header text-center">
            <div class="card-title text-xl">مرحباً بك</div>
            <div class="card-description">سجّل الدخول ببريدك الإلكتروني وكلمة المرور</div>
        </div>
        <div class="card-content">
            <form method="POST" action="{{ route('login.attempt') }}" class="grid gap-5">
                @csrf
                <x-field label="البريد الإلكتروني" name="email">
                    <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autofocus dir="ltr" @error('email') aria-invalid="true" @enderror>
                </x-field>
                <x-field label="كلمة المرور" name="password">
                    <input id="password" name="password" type="password" class="input" required dir="ltr">
                </x-field>
                <label class="label font-normal"><input type="checkbox" name="remember" class="checkbox"> تذكرني</label>
                <button class="btn btn-default w-full"><x-icon name="log-in" /> تسجيل الدخول</button>
            </form>
        </div>
    </div>
    <p class="text-center text-xs text-muted-foreground">نسيت كلمة المرور؟ تواصل مع الإدارة لإعادة تعيينها.</p>
</div>
</body>
</html>
