<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** صفحات حساسة (حسابات المديرين، إعدادات النظام) لمدير النظام فقط */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'هذه الصفحة لمدير النظام فقط');

        return $next($request);
    }
}
