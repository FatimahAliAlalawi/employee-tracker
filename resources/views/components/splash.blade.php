{{--
    شاشة الدخول (Intro) — تظهر أول ما يُفتح النظام، مرة واحدة لكل جلسة متصفح.
    - تُضاف في أول <body> في: auth/login.blade.php و layouts/app.blade.php
    - "مرة واحدة": مفتاح sessionStorage باسم tracker.splash. إغلاق المتصفح يعيدها.
    - تُتخطى بالنقر أو بأي زر، وتُختصر لمن فعّل "تقليل الحركة" في نظامه.
    - تُطفأ من الإعدادات: intro_enabled (التبويب "عام").
    - CSS و JS مضمّنان هنا عمداً حتى لا تحتاج npm run build ولا تتأخر عن الظهور.
--}}
@if (\App\Tracker\Settings::get('intro_enabled'))
<div id="tracker-splash" role="presentation" aria-hidden="true">
    <div class="ts-inner">
        {{-- شعار المعهد الكامل: public/images/brand/logo-full.png --}}
        <div class="ts-logo"><img src="{{ asset('images/brand/logo-full.png') }}" alt=""></div>
        <h1 class="ts-title">{{ \App\Tracker\Settings::get('system_name') }}</h1>
        <p class="ts-sub">Employee Work Tracker</p>
        <div class="ts-bar"><span></span></div>
    </div>
</div>
<style>
    #tracker-splash { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center;
        background: var(--background); color: var(--foreground); cursor: pointer; transition: opacity .5s ease, visibility .5s; }
    #tracker-splash.ts-hide { opacity: 0; visibility: hidden; }
    #tracker-splash .ts-inner { display: grid; justify-items: center; gap: 14px; text-align: center; padding: 24px; }
    /* الشعار يظهر بحركة تكبير؛ في الوضع الداكن يوضع على خلفية بيضاء لأن ألوانه داكنة */
    #tracker-splash .ts-logo { border-radius: 20px; padding: 8px 16px; animation: ts-pop .8s cubic-bezier(.2, .9, .3, 1.2) both; }
    .dark #tracker-splash .ts-logo { background: #fff; box-shadow: 0 20px 50px -20px #000a; }
    #tracker-splash .ts-logo img { height: clamp(110px, 22vw, 170px); width: auto; display: block; }
    #tracker-splash .ts-title { font-size: clamp(22px, 4vw, 32px); font-weight: 700; letter-spacing: -.01em; margin-top: 8px; animation: ts-up .6s .55s ease-out both; }
    #tracker-splash .ts-sub { font-size: 14px; color: var(--muted-foreground); letter-spacing: .2em; text-transform: uppercase; animation: ts-up .6s .75s ease-out both; }
    #tracker-splash .ts-bar { width: 160px; height: 3px; border-radius: 99px; background: var(--muted); overflow: hidden; margin-top: 18px; animation: ts-up .4s .9s ease-out both; }
    #tracker-splash .ts-bar span { display: block; height: 100%; width: 100%; background: var(--brand-gradient); transform-origin: right; transform: scaleX(0); animation: ts-load 1.3s 1s ease-in-out forwards; }
    @keyframes ts-pop { from { transform: scale(.7) translateY(14px); opacity: 0 } to { transform: none; opacity: 1 } }
    @keyframes ts-up { from { transform: translateY(12px); opacity: 0 } to { transform: none; opacity: 1 } }
    @keyframes ts-load { to { transform: scaleX(1) } }
    @media (prefers-reduced-motion: reduce) { #tracker-splash *, #tracker-splash { animation-duration: .01s !important; animation-delay: 0s !important; } }
</style>
<script>
    (function () {
        var el = document.getElementById('tracker-splash');
        // سبق عرضها في هذه الجلسة ⇒ تُحذف قبل أن تظهر (بدون وميض)
        if (sessionStorage.getItem('tracker.splash')) { el.remove(); return; }
        sessionStorage.setItem('tracker.splash', '1');
        document.documentElement.style.overflow = 'hidden';
        var reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
        var done = false;
        function hide() {
            if (done) return; done = true;
            el.classList.add('ts-hide');
            document.documentElement.style.overflow = '';
            setTimeout(function () { el.remove(); }, 550);
        }
        el.addEventListener('click', hide);
        document.addEventListener('keydown', hide, { once: true });
        setTimeout(hide, reduced ? 600 : 2500);
    })();
</script>
@endif
