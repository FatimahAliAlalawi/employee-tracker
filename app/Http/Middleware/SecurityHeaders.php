<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * رؤوس أمان تُضاف لكل استجابة (مسجلة لكل الطلبات في bootstrap/app.php).
 * - X-Frame-Options: يمنع تضمين النظام داخل iframe في موقع آخر (هجوم Clickjacking).
 * - X-Content-Type-Options: يمنع المتصفح من تخمين نوع الملف (مهم للمرفقات).
 * - Referrer-Policy: لا تُرسل روابط النظام الكاملة لمواقع خارجية.
 * - Permissions-Policy: الموقع الجغرافي مسموح للنظام نفسه فقط (يحتاجه الحضور)، والكاميرا والمايك ممنوعة.
 * إذا احتجت تضمين صفحة من النظام في موقع المعهد، عدّل X-Frame-Options هنا.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');

        return $response;
    }
}
