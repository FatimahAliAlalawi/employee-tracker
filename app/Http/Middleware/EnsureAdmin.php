<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** يمنع غير المديرين من دخول /admin (يعيد 403) */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'هذه الصفحة للإدارة فقط');

        return $next($request);
    }
}
