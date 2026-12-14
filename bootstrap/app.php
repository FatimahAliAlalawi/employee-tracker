<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\TrackSession;
use App\Tracker\AttendanceException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // أسماء مختصرة للـ middleware المستخدمة في routes/web.php
        $middleware->alias([
            'admin' => EnsureAdmin::class,          // يسمح لـ admin و super_admin فقط
            'super' => EnsureSuperAdmin::class,     // super_admin فقط
            'tracker' => TrackSession::class,       // حساب نشط + مهلة جلسة الموظف
        ]);
        // رؤوس الأمان على كل الاستجابات (App\Http\Middleware\SecurityHeaders)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // تمكين المصادقة بالجلسة لطلبات /api القادمة من نفس النطاق (Sanctum SPA)
        $middleware->statefulApi();
        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // رفض الحضور يعاد كـ JSON برمز 422 مع رسالة عربية
        $exceptions->render(function (AttendanceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        });
    })->create();
