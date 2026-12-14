<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\PermissionRequest;
use App\Models\SickLeave;
use App\Tracker\Audit;
use App\Tracker\FileStore;
use App\Tracker\Notifier;
use App\Tracker\WorkCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * طلبات الموظف الثلاثة في كنترولر واحد:
 *   type = leave      → الإجازة السنوية (leave_requests) — تحسب أيام العمل فقط وتتحقق من الرصيد.
 *   type = sick       → الإجازة المرضية (sick_leaves) — تقرير طبي إلزامي كمرفق.
 *   type = permission → الاستئذان (permission_requests) — من/إلى خلال يوم.
 * الخصم من رصيد الإجازة يحدث عند موافقة الإدارة (Admin\RequestController::decide) وليس عند الطلب.
 */
class RequestController extends Controller
{
    public function index(Request $request, string $type)
    {
        $user = $request->user();
        $model = $this->model($type);

        return view('employee.requests', [
            'type' => $type,
            'items' => $model::where('user_id', $user->id)->latest()->get(),
            'balance' => $user->leaveBalance(),
        ]);
    }

    public function store(Request $request, string $type)
    {
        $user = $request->user();

        if ($type === 'permission') {
            $data = $request->validate([
                'date' => 'required|date|after_or_equal:today',
                'from_time' => 'required|date_format:H:i',
                'to_time' => 'required|date_format:H:i|after:from_time',
                'reason' => 'required|string|max:1000',
            ], [], ['date' => 'التاريخ', 'from_time' => 'من', 'to_time' => 'إلى', 'reason' => 'السبب']);
            $data['minutes'] = (int) Carbon::parse($data['from_time'])->diffInMinutes(Carbon::parse($data['to_time']));
            $item = PermissionRequest::create($data + ['user_id' => $user->id]);
            $label = 'استئذان';
        } else {
            $data = $request->validate([
                'start_date' => 'required|date' . ($type === 'leave' ? '|after_or_equal:today' : ''),
                'end_date' => 'required|date|after_or_equal:start_date',
                'reason' => ($type === 'sick' ? 'required' : 'nullable') . '|string|max:1000',
                'file' => ($type === 'sick' ? 'required|' : 'nullable|') . FileStore::rule(),
            ], [], ['start_date' => 'تاريخ البداية', 'end_date' => 'تاريخ النهاية', 'reason' => 'السبب', 'file' => 'التقرير الطبي']);

            [$s, $e] = [Carbon::parse($data['start_date']), Carbon::parse($data['end_date'])];
            $days = WorkCalendar::workingDaysBetween($s, $e);
            if ($days === 0) {
                throw ValidationException::withMessages(['end_date' => 'الفترة المختارة لا تحتوي أي يوم عمل']);
            }

            // منع التداخل مع إجازة سنوية أو مرضية قائمة (معلقة أو معتمدة)
            // (خلل سابق: طلبان لنفس الأيام يُخصمان مرتين من الرصيد)
            $overlaps = fn (string $model) => $model::where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])
                ->whereDate('start_date', '<=', $e->toDateString())->whereDate('end_date', '>=', $s->toDateString())->exists();
            if ($overlaps(LeaveRequest::class) || $overlaps(SickLeave::class)) {
                throw ValidationException::withMessages(['start_date' => 'لديك إجازة أخرى (معلقة أو معتمدة) في نفس الفترة']);
            }

            if ($type === 'leave') {
                // الإجازة السنوية داخل سنة واحدة لأن الرصيد سنوي
                if ($s->year !== $e->year) {
                    throw ValidationException::withMessages(['end_date' => 'قسّم الإجازة على طلبين: واحد لكل سنة (الرصيد سنوي)']);
                }
                $balance = $user->leaveBalance($s->year);
                $pending = LeaveRequest::where('user_id', $user->id)->where('status', 'pending')->whereYear('start_date', $s->year)->sum('working_days');
                if ($days + $pending > $balance->remaining()) {
                    throw ValidationException::withMessages(['end_date' => "الرصيد غير كافٍ: المطلوب {$days} يوم، المتاح " . ($balance->remaining() - $pending)]);
                }
                $item = LeaveRequest::create(['user_id' => $user->id, 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'working_days' => $days, 'reason' => $data['reason'] ?? null]);
                $label = 'إجازة سنوية';
            } else {
                $item = SickLeave::create(['user_id' => $user->id, 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'days' => $days, 'reason' => $data['reason']]);
                FileStore::attach($item, $request->file('file'));
                $label = 'إجازة مرضية';
            }
        }

        Notifier::admins('طلب ' . $label . ' جديد', $user->name, route('admin.requests.index', $type), 'request');
        Audit::log('request.' . $type . '.created', $item, 'طلب ' . $label);

        return back()->with('success', 'تم إرسال الطلب للإدارة');
    }

    /** إلغاء إجازة سنوية ما زالت قيد الانتظار */
    public function cancel(Request $request, LeaveRequest $leave)
    {
        abort_unless($leave->user_id === $request->user()->id && $leave->status === 'pending', 403);
        $leave->update(['status' => 'cancelled']);
        Audit::log('request.leave.cancelled', $leave, 'إلغاء طلب إجازة');

        return back()->with('success', 'تم إلغاء الطلب');
    }

    private function model(string $type): string
    {
        return ['leave' => LeaveRequest::class, 'sick' => SickLeave::class, 'permission' => PermissionRequest::class][$type];
    }
}
