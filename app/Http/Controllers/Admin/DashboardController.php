<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\DailyUpdate;
use App\Models\Issue;
use App\Models\LeaveRequest;
use App\Models\PermissionRequest;
use App\Models\SickLeave;
use App\Models\Task;
use App\Models\User;
use App\Tracker\WorkCalendar;

/**
 * لوحة القيادة: صورة سريعة عن اليوم.
 * - "الحاضرون الآن" = لديهم check_in بدون check_out اليوم.
 * - "الغائبون" = موظفون نشطون بدون أي حضور اليوم (فقط في يوم عمل).
 * - Timeline = سجل التدقيق لليوم (آخر 25 حدث).
 */
class DashboardController extends Controller
{
    public function index()
    {
        $employees = User::where('role', 'employee')->where('is_active', true)->get();
        $todayRecords = AttendanceRecord::with('user')->whereDate('date', today())->get();
        $presentIds = $todayRecords->whereNotNull('check_in_at')->pluck('user_id')->unique();
        $updatedIds = DailyUpdate::whereDate('date', today())->pluck('user_id');
        $onLeave = LeaveRequest::where('status', 'approved')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->pluck('user_id')
            ->merge(SickLeave::where('status', 'approved')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->pluck('user_id'));

        $statusCounts = Task::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.dashboard', [
            'employeesCount' => $employees->count(),
            'presentCount' => $presentIds->count(),
            'lateCount' => $todayRecords->where('status', 'late')->pluck('user_id')->unique()->count(),
            // الغائب = لم يحضر اليوم وليس في إجازة سنوية/مرضية معتمدة (نفس قاعدة tracker:daily-check)
            'absent' => WorkCalendar::isWorkDay(now()) ? $employees->whereNotIn('id', $presentIds)->whereNotIn('id', $onLeave)->values() : collect(),
            'onLeaveCount' => $onLeave->unique()->count(),
            'workingNow' => $todayRecords->whereNotNull('check_in_at')->whereNull('check_out_at'),
            'openTasks' => Task::where('status', '!=', 'done')->count(),
            'overdueTasks' => Task::overdue()->count(),
            'reviewTasks' => $statusCounts['review'] ?? 0,
            'statusCounts' => $statusCounts,
            'openIssues' => Issue::with('user')->where('status', '!=', 'resolved')->latest()->limit(6)->get(),
            'openIssuesCount' => Issue::where('status', '!=', 'resolved')->count(),
            'pendingRequests' => LeaveRequest::where('status', 'pending')->count() + SickLeave::where('status', 'pending')->count() + PermissionRequest::where('status', 'pending')->count(),
            'updatesToday' => $updatedIds->count(),
            'missingUpdates' => $employees->whereNotIn('id', $updatedIds)->values(),
            'timeline' => AuditLog::with('user')->whereDate('created_at', today())->latest()->limit(25)->get(),
            'overdueList' => Task::with('owner')->overdue()->orderBy('due_date')->limit(6)->get(),
        ]);
    }
}
