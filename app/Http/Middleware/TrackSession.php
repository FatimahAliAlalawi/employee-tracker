<?php

namespace App\Http\Middleware;

use App\Tracker\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * يعمل على كل صفحات المستخدم المسجل:
 *  1) إذا عُطّل الحساب أثناء الجلسة ⇒ تسجيل خروج فوري.
 *  2) للموظفين فقط: إنهاء الجلسة بعد عدم النشاط لمدة employee_session_minutes (من الإعدادات).
 *     (مدة الجلسة العامة في .env عبر SESSION_LIFETIME تبقى الحد الأعلى للجميع)
 */
class TrackSession
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            return $this->logout($request, 'تم تعطيل حسابك. تواصل مع الإدارة.');
        }

        // طلبات API بالتوكن (Bearer) ليس لها جلسة ⇒ لا تُطبق مهلة عدم النشاط عليها
        if ($user && ! $user->isAdmin() && $request->hasSession()) {
            $limit = (int) Settings::get('employee_session_minutes') * 60;
            // AuthController يضع last_activity_at عند كل دخول. غيابه يعني جلسة جديدة أُعيد إنشاؤها
            // تلقائياً من كوكي "تذكرني" ⇒ تُعامل كمنتهية حتى لا تتجاوز مهلة عدم النشاط.
            $last = $request->session()->get('last_activity_at');
            if ($limit > 0 && ($last === null || time() - (int) $last > $limit)) {
                return $this->logout($request, 'انتهت الجلسة بسبب عدم النشاط. سجّل الدخول مجدداً.');
            }
            $request->session()->put('last_activity_at', time());
        }

        return $next($request);
    }

    private function logout(Request $request, string $message)
    {
        // طلب API بالتوكن (بدون جلسة): نلغي توكنات المستخدم ونرد 401
        // (خلل سابق: Auth::logout() على حارس Sanctum يرمي خطأ 500)
        if (! $request->hasSession()) {
            $request->user()?->tokens()->delete();

            return response()->json(['message' => $message], 401);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => $message], 401)
            : redirect()->route('login')->withErrors(['email' => $message]);
    }
}
