<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\DailyUpdate;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\UpdateComment;
use App\Tracker\Audit;
use App\Tracker\PerformanceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** صفحات الموظف العامة: الرئيسية، ردود الإدارة، الأداء، الحساب */
class PortalController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        // المدير يُحوَّل للوحة الإدارة، إلا إذا طلب واجهة الموظف صراحة (?portal=1)
        if ($user->isAdmin() && ! $request->boolean('portal')) {
            return redirect()->route('admin.dashboard');
        }

        return view('employee.dashboard', [
            'today' => AttendanceRecord::where('user_id', $user->id)->whereDate('date', today())->get(),
            'tasks' => Task::forUser($user->id)->where('status', '!=', 'done')->orderByRaw('due_date is null, due_date')->limit(6)->get(),
            'overdue' => Task::forUser($user->id)->overdue()->count(),
            'openTasks' => Task::forUser($user->id)->where('status', '!=', 'done')->count(),
            'updatedToday' => DailyUpdate::where('user_id', $user->id)->whereDate('date', today())->exists(),
            'balance' => $user->leaveBalance(),
            'performance' => (new PerformanceService)->forUser($user, now()->format('Y-m')),
        ]);
    }

    /** ردود الإدارة: تعليقات المديرين على تحديثات الموظف + تعليقاتهم على مهامه */
    public function responses(Request $request)
    {
        $user = $request->user();

        $updateComments = UpdateComment::with(['user', 'dailyUpdate'])
            ->whereHas('dailyUpdate', fn ($q) => $q->where('user_id', $user->id))
            ->where('user_id', '!=', $user->id)->latest()->limit(50)->get()
            ->map(fn ($c) => ['type' => 'تحديث يومي', 'ref' => $c->dailyUpdate->date->format('Y-m-d'), 'url' => route('updates.show', $c->daily_update_id), 'by' => $c->user?->name, 'body' => $c->body, 'at' => $c->created_at]);

        $taskComments = TaskComment::with(['user', 'task'])
            ->whereHas('task', fn ($q) => $q->forUser($user->id))
            ->whereHas('user', fn ($q) => $q->whereIn('role', ['admin', 'super_admin']))
            ->latest()->limit(50)->get()
            ->map(fn ($c) => ['type' => 'مهمة', 'ref' => $c->task->title, 'url' => route('tasks.show', $c->task_id), 'by' => $c->user?->name, 'body' => $c->body, 'at' => $c->created_at]);

        $items = $updateComments->concat($taskComments)->sortByDesc('at')->values();

        return view('employee.responses', compact('items'));
    }

    public function performance(Request $request)
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month), 404);

        return view('employee.performance', [
            'data' => (new PerformanceService)->forUser($request->user(), $month),
            'month' => $month,
        ]);
    }

    public function account()
    {
        return view('employee.account');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['current_password' => 'كلمة المرور الحالية', 'password' => 'كلمة المرور الجديدة']);

        $request->user()->update(['password' => $request->password]);
        Audit::log('auth.password_changed', $request->user(), 'تغيير كلمة المرور');

        return back()->with('success', 'تم تغيير كلمة المرور بنجاح');
    }
}
