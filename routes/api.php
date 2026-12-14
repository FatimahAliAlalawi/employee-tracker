<?php

/*
|--------------------------------------------------------------------------
| REST API  (البادئة: /api)
|--------------------------------------------------------------------------
| المصادقة عبر Sanctum:
|  - من المتصفح (نفس النطاق): تعمل بالجلسة تلقائياً (statefulApi في bootstrap/app.php).
|  - من تطبيق خارجي: Authorization: Bearer <token>  (يُنشأ التوكن عبر POST /api/token).
*/

use App\Http\Controllers\Api\TrackerApiController;
use Illuminate\Support\Facades\Route;

Route::post('/token', [TrackerApiController::class, 'token'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'tracker'])->group(function () {
    Route::get('/me', [TrackerApiController::class, 'me']);
    Route::get('/tasks', [TrackerApiController::class, 'tasks']);
    Route::patch('/tasks/{task}', [TrackerApiController::class, 'updateTask']);
    Route::get('/attendance', [TrackerApiController::class, 'attendance']);
    Route::post('/attendance/check-in', [TrackerApiController::class, 'checkIn']);
    Route::post('/attendance/check-out', [TrackerApiController::class, 'checkOut']);
    Route::get('/notifications', [TrackerApiController::class, 'notifications']);
});
