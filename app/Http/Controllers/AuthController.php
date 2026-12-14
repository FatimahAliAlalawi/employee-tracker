<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Tracker\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * تسجيل الدخول والخروج.
 *
 * طبقتا حماية من التخمين:
 *  1) RateLimiter: 5 محاولات في الدقيقة لكل (بريد + IP).
 *  2) قفل الحساب: بعد 5 محاولات فاشلة متتالية يُقفل الحساب 15 دقيقة (users.locked_until).
 *     لفك القفل يدوياً: UPDATE users SET locked_until = NULL, failed_logins = 0 WHERE email = '...';
 */
class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::lower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'محاولات كثيرة. حاول بعد ' . RateLimiter::availableIn($key) . ' ثانية.']);
        }

        $user = User::where('email', $data['email'])->first();

        if ($user?->locked_until?->isFuture()) {
            throw ValidationException::withMessages(['email' => 'الحساب مقفل مؤقتاً حتى ' . $user->locked_until->format('H:i')]);
        }

        if (! Auth::attempt($data, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            $user?->registerFailedLogin(); // نفس العداد يستخدمه API (/api/token)
            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة']);
        }

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'الحساب معطل. تواصل مع الإدارة.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate(); // منع Session Fixation
        $request->session()->put('last_activity_at', time());
        $user->update(['failed_logins' => 0, 'locked_until' => null, 'last_login_at' => now()]);
        Audit::log('auth.login', $user, 'تسجيل دخول');

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('home'));
    }

    public function logout(Request $request)
    {
        Audit::log('auth.logout', $request->user(), 'تسجيل خروج');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
