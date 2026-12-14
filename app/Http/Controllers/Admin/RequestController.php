<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\PermissionRequest;
use App\Models\SickLeave;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * إدارة الإجازات السنوية / المرضية / الاستئذانات.
 * - الموافقة على إجازة سنوية تخصم working_days من رصيد سنة start_date (leave_balances.used_days).
 * - لا يمكن تغيير قرار سابق (الطلب يجب أن يكون pending).
 * - تعديل الرصيد: balance() يغير total_days لسنة محددة.
 */
class RequestController extends Controller
{
    private const MODELS = ['leave' => LeaveRequest::class, 'sick' => SickLeave::class, 'permission' => PermissionRequest::class];
    private const LABELS = ['leave' => 'الإجازة السنوية', 'sick' => 'الإجازة المرضية', 'permission' => 'الاستئذان'];

    public function index(Request $request, string $type)
    {
        $model = self::MODELS[$type];
        $status = $request->query('status', 'pending');

        $items = $model::with(array_merge(['user.department', 'reviewer'], $type === 'sick' ? ['attachments'] : []))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->latest()->paginate(30)->withQueryString();

        $balances = $type === 'leave'
            ? User::where('role', 'employee')->where('is_active', true)->orderBy('name')->get()->map(fn ($u) => ['user' => $u, 'balance' => $u->leaveBalance()])
            : collect();

        return view('admin.requests', [
            'type' => $type, 'items' => $items, 'status' => $status, 'balances' => $balances,
            'counts' => $model::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function decide(Request $request, string $type, int $id)
    {
        $item = self::MODELS[$type]::findOrFail($id);
        // أخطاء العمل تُعرض كرسالة في نفس الصفحة وليس صفحة خطأ 422
        if ($item->status !== 'pending') {
            return back()->with('error', 'تم اتخاذ قرار في هذا الطلب مسبقاً');
        }
        $data = $request->validate(['decision' => 'required|in:approved,rejected', 'admin_note' => 'nullable|string|max:1000']);

        if ($type === 'leave' && $data['decision'] === 'approved') {
            $balance = $item->user->leaveBalance($item->start_date->year);
            if ($balance->remaining() < $item->working_days) {
                return back()->with('error', "رصيد {$item->user->name} لا يكفي: المتبقي {$balance->remaining()} والمطلوب {$item->working_days}");
            }
        }

        DB::transaction(function () use ($item, $data, $type, $request) {
            if ($type === 'leave' && $data['decision'] === 'approved') {
                $item->user->leaveBalance($item->start_date->year)->increment('used_days', $item->working_days);
            }
            $item->update(['status' => $data['decision'], 'admin_note' => $data['admin_note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        });

        $word = $data['decision'] === 'approved' ? 'قبول' : 'رفض';
        Notifier::send($item->user, "تم {$word} طلب " . self::LABELS[$type], $data['admin_note'] ?? null, route('requests.index', $type), 'request', true);
        Audit::log("request.{$type}.{$data['decision']}", $item, "{$word} طلب " . self::LABELS[$type] . ' لـ ' . $item->user->name);

        return back()->with('success', "تم {$word} الطلب");
    }

    public function balance(Request $request, User $user)
    {
        $data = $request->validate(['year' => 'required|integer|min:2000|max:2100', 'total_days' => 'required|numeric|min:0|max:365']);
        $b = $user->leaveBalance((int) $data['year']);
        $old = $b->total_days;
        $b->update(['total_days' => $data['total_days']]);
        Audit::log('leave.balance_changed', $user, "تعديل رصيد {$user->name} لعام {$data['year']}: {$old} ← {$data['total_days']}");

        return back()->with('success', 'تم تعديل الرصيد');
    }
}
