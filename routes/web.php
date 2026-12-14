<?php

/*
|--------------------------------------------------------------------------
| مسارات الويب
|--------------------------------------------------------------------------
| 1) الضيف: تسجيل الدخول.
| 2) واجهة الموظف: كل مستخدم مسجل (middleware: auth + tracker).
| 3) لوحة الإدارة: البادئة /admin وأسماء المسارات admin.* (middleware إضافي: admin).
| 4) صفحات مدير النظام فقط: middleware super.
| لعرض كل المسارات: php artisan route:list
*/

use App\Http\Controllers\Admin;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Employee;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'tracker'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ===================== واجهة الموظف =====================
    Route::get('/', [Employee\PortalController::class, 'dashboard'])->name('home');

    Route::get('/attendance', [Employee\AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/check-in', [Employee\AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/attendance/check-out', [Employee\AttendanceController::class, 'checkOut'])->name('attendance.check-out');

    Route::get('/updates', [Employee\DailyUpdateController::class, 'index'])->name('updates.index');
    Route::post('/updates', [Employee\DailyUpdateController::class, 'store'])->name('updates.store');
    Route::get('/updates/{update}', [Employee\DailyUpdateController::class, 'show'])->name('updates.show');

    Route::get('/tasks', [Employee\TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}', [Employee\TaskController::class, 'show'])->name('tasks.show');
    Route::post('/tasks/{task}/status', [Employee\TaskController::class, 'status'])->name('tasks.status');
    Route::post('/tasks/{task}/comments', [Employee\TaskController::class, 'comment'])->name('tasks.comment');
    Route::post('/tasks/{task}/attachments', [Employee\TaskController::class, 'attach'])->name('tasks.attach');
    Route::post('/tasks/{task}/checklist', [Employee\TaskController::class, 'addChecklist'])->name('tasks.checklist.add');
    Route::post('/tasks/{task}/checklist/{item}', [Employee\TaskController::class, 'toggleChecklist'])->name('tasks.checklist.toggle');

    Route::get('/help', [Employee\HelpRequestController::class, 'index'])->name('help.index');
    Route::post('/help', [Employee\HelpRequestController::class, 'store'])->name('help.store');
    Route::post('/help/{help}/respond', [Employee\HelpRequestController::class, 'respond'])->name('help.respond');

    Route::get('/responses', [Employee\PortalController::class, 'responses'])->name('responses');
    Route::get('/performance', [Employee\PortalController::class, 'performance'])->name('performance');
    Route::get('/account', [Employee\PortalController::class, 'account'])->name('account');
    Route::post('/account/password', [Employee\PortalController::class, 'password'])->name('account.password');

    // الإجازات والإجازات المرضية والاستئذانات (كنترولر واحد، النوع في المسار)
    Route::get('/requests/{type}', [Employee\RequestController::class, 'index'])->whereIn('type', ['leave', 'sick', 'permission'])->name('requests.index');
    Route::post('/requests/{type}', [Employee\RequestController::class, 'store'])->whereIn('type', ['leave', 'sick', 'permission'])->name('requests.store');
    Route::post('/requests/leave/{leave}/cancel', [Employee\RequestController::class, 'cancel'])->name('requests.cancel');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');

    // ===================== لوحة الإدارة =====================
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/search', SearchController::class)->name('search');

        Route::get('/attendance', [Admin\AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/audits', [Admin\AttendanceController::class, 'audits'])->name('attendance.audits');
        Route::put('/attendance/{record}', [Admin\AttendanceController::class, 'update'])->name('attendance.update');

        Route::resource('employees', Admin\EmployeeController::class)->except(['show', 'destroy']);
        Route::post('/employees/{employee}/toggle', [Admin\EmployeeController::class, 'toggle'])->name('employees.toggle');
        Route::post('/employees/{employee}/reset-password', [Admin\EmployeeController::class, 'resetPassword'])->name('employees.reset-password');

        Route::get('/departments', [Admin\DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [Admin\DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [Admin\DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [Admin\DepartmentController::class, 'destroy'])->name('departments.destroy');

        Route::get('/tasks/submitted', [Admin\TaskController::class, 'submitted'])->name('tasks.submitted');
        Route::resource('tasks', Admin\TaskController::class)->except(['edit']);
        Route::post('/tasks/{task}/members', [Admin\TaskController::class, 'addMember'])->name('tasks.members.add');
        Route::delete('/tasks/{task}/members/{user}', [Admin\TaskController::class, 'removeMember'])->name('tasks.members.remove');
        Route::post('/tasks/{task}/transfer', [Admin\TaskController::class, 'transfer'])->name('tasks.transfer');

        Route::resource('projects', Admin\ProjectController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('/projects/{project}/tasks', [Admin\ProjectController::class, 'createTask'])->name('projects.tasks.create');
        Route::post('/projects/{project}/link', [Admin\ProjectController::class, 'link'])->name('projects.link');
        Route::post('/projects/{project}/unlink/{task}', [Admin\ProjectController::class, 'unlink'])->name('projects.unlink');
        Route::post('/projects/{project}/move/{task}/{dir}', [Admin\ProjectController::class, 'move'])->whereIn('dir', ['up', 'down'])->name('projects.move');

        Route::get('/team', [Admin\TaskController::class, 'team'])->name('team');

        Route::get('/performance', [Admin\PerformanceController::class, 'index'])->name('performance.index');
        Route::post('/performance/review', [Admin\PerformanceController::class, 'review'])->name('performance.review');

        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');

        Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit');

        Route::get('/requests/{type}', [Admin\RequestController::class, 'index'])->whereIn('type', ['leave', 'sick', 'permission'])->name('requests.index');
        Route::post('/requests/{type}/{id}/decide', [Admin\RequestController::class, 'decide'])->whereIn('type', ['leave', 'sick', 'permission'])->name('requests.decide');
        Route::post('/leave-balance/{user}', [Admin\RequestController::class, 'balance'])->name('requests.balance');

        Route::get('/issues', [Admin\IssueController::class, 'index'])->name('issues.index');
        Route::get('/issues/{issue}', [Admin\IssueController::class, 'show'])->name('issues.show');
        Route::post('/issues/{issue}/log', [Admin\IssueController::class, 'log'])->name('issues.log');

        Route::get('/updates', [Admin\DailyUpdateController::class, 'index'])->name('updates.index');
        Route::get('/updates/{update}', [Admin\DailyUpdateController::class, 'show'])->name('updates.show');
        Route::post('/updates/{update}/comments', [Admin\DailyUpdateController::class, 'comment'])->name('updates.comment');

        Route::get('/settings', [Admin\SettingsController::class, 'index'])->name('settings');
        Route::post('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-mail', [Admin\SettingsController::class, 'testMail'])->name('settings.test-mail');

        // حسابات مديري النظام: لمدير النظام فقط
        Route::middleware('super')->get('/admins', [Admin\EmployeeController::class, 'admins'])->name('admins');
    });
});
