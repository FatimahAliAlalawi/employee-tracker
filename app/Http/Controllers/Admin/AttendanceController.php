<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceAudit;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\User;
use App\Tracker\AttendanceService;
use App\Tracker\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * إدارة الحضور: عرض السجلات مع التصفية + التعديل اليدوي + سجل تدقيق الحضور.
 * إعدادات الدوام (الأوقات، النطاق الجغرافي، IP) في صفحة الإعدادات: Admin\SettingsController.
 * كل تعديل يدوي يُسجل في attendance_audits بالقيم القديمة والجديدة.
 */
class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? today();
        $to = $request->date('to') ?? today();

        $q = AttendanceRecord::with('user.department')
            // whereDate بدل whereBetween: على SQLite كان اليوم الأخير (واليوم الحالي افتراضياً) يسقط من النتائج
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->department_id, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->where('department_id', $v)))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v));

        $summary = (clone $q)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        return view('admin.attendance.index', [
            'records' => $q->orderByDesc('date')->orderByDesc('check_in_at')->paginate(40)->withQueryString(),
            'summary' => $summary,
            'from' => $from, 'to' => $to,
            'users' => User::where('role', 'employee')->orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, AttendanceRecord $record, AttendanceService $service)
    {
        $data = $request->validate([
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'status' => 'required|in:present,late,early_leave,absent',
            'note' => 'required|string|max:500',
        ], [], ['note' => 'سبب التعديل']);

        $old = $record->only(['check_in_at', 'check_out_at', 'status', 'worked_minutes']);
        $date = $record->date->toDateString();
        $in = $data['check_in'] ? Carbon::parse("$date {$data['check_in']}") : null;
        $out = $data['check_out'] ? Carbon::parse("$date {$data['check_out']}") : null;

        $record->update([
            'check_in_at' => $in,
            'check_out_at' => $out,
            'worked_minutes' => ($in && $out && $out->gt($in)) ? (int) $in->diffInMinutes($out) : 0,
            'status' => $data['status'],
            'note' => $data['note'],
        ]);

        $service->audit($record, $request->user(), 'manual_edit', array_map(fn ($v) => $v instanceof Carbon ? $v->toDateTimeString() : $v, $old), $record->only(['check_in_at', 'check_out_at', 'status', 'worked_minutes']), $data['note'], $request->ip());
        Audit::log('attendance.edited', $record, "تعديل يدوي لحضور {$record->user->name} يوم {$date}");

        return back()->with('success', 'تم تعديل السجل');
    }

    public function audits(Request $request)
    {
        $audits = AttendanceAudit::with(['user', 'record.user'])
            ->when($request->action, fn ($q, $v) => $q->where('action', $v))
            ->latest()->paginate(50)->withQueryString();

        return view('admin.attendance.audits', compact('audits'));
    }
}
