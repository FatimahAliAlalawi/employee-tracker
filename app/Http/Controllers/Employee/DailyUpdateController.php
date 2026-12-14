<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\DailyUpdate;
use App\Models\Issue;
use App\Models\Task;
use App\Tracker\Audit;
use App\Tracker\FileStore;
use App\Tracker\Notifier;
use App\Tracker\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * التحديث اليومي.
 * - تحديث واحد لكل يوم (unique user_id+date). الإرسال مرة ثانية في نفس اليوم يعدّل التحديث الموجود.
 * - إذا has_problem = نعم ⇒ يُنشأ/يُحدَّث سجل في issues ويُبلَّغ المديرون (+ واتساب إن كانت مرتفعة/حرجة).
 */
class DailyUpdateController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('employee.updates.index', [
            'todayUpdate' => DailyUpdate::with('issue')->where('user_id', $user->id)->whereDate('date', today())->first(),
            'history' => DailyUpdate::withCount('comments')->where('user_id', $user->id)->latest('date')->paginate(15),
            'myTasks' => Task::forUser($user->id)->where('status', '!=', 'done')->pluck('title'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'achievements' => 'required|string|max:5000',
            'current_work' => 'nullable|string|max:3000',
            'tomorrow_plan' => (Settings::get('daily_update_require_plan') ? 'required' : 'nullable') . '|string|max:3000',
            'has_problem' => 'boolean',
            'problem_description' => 'required_if:has_problem,1|nullable|string|max:3000',
            'severity' => 'required_if:has_problem,1|nullable|in:low,medium,high,critical',
            'impact' => 'nullable|string|max:2000',
            'needs_help' => 'boolean',
            'help_details' => 'required_if:needs_help,1|nullable|string|max:2000',
            'files' => 'nullable|array|max:10',
            'files.*' => FileStore::rule(),
        ], [], [
            'achievements' => 'الإنجازات', 'tomorrow_plan' => 'خطة الغد', 'problem_description' => 'وصف المشكلة',
            'severity' => 'مستوى الأهمية', 'help_details' => 'نوع المساعدة', 'files.*' => 'المرفق',
        ]);

        $user = $request->user();

        $update = DB::transaction(function () use ($data, $user, $request) {
            // البحث بـ whereDate (انظر الملاحظة في AttendanceService::checkIn)
            $update = DailyUpdate::where('user_id', $user->id)->whereDate('date', today())->first()
                ?? new DailyUpdate(['user_id' => $user->id, 'date' => today()->toDateString()]);
            $update->fill([
                'achievements' => $data['achievements'],
                'current_work' => $data['current_work'] ?? null,
                'tomorrow_plan' => $data['tomorrow_plan'] ?? null,
                'has_problem' => (bool) ($data['has_problem'] ?? false),
                'status' => 'submitted',
            ])->save();

            if ($update->has_problem) {
                $issue = Issue::updateOrCreate(['daily_update_id' => $update->id], [
                    'user_id' => $user->id,
                    'description' => $data['problem_description'],
                    'severity' => $data['severity'],
                    'impact' => $data['impact'] ?? null,
                    'needs_help' => (bool) ($data['needs_help'] ?? false),
                    'help_details' => $data['help_details'] ?? null,
                ]);
                if ($issue->wasRecentlyCreated) {
                    $issue->logs()->create(['user_id' => $user->id, 'status' => 'open', 'note' => 'تم الإبلاغ عن المشكلة من التحديث اليومي']);
                    Notifier::admins('مشكلة جديدة: ' . $user->name, mb_substr($issue->description, 0, 120), route('admin.issues.show', $issue), 'issue', in_array($issue->severity, ['high', 'critical'], true));
                }
            } else {
                $update->issue?->delete();
            }

            FileStore::attach($update, $request->file('files'));

            return $update;
        });

        Audit::log($update->wasRecentlyCreated ? 'update.created' : 'update.edited', $update, 'التحديث اليومي ليوم ' . $update->date->format('Y-m-d'));
        if ($update->wasRecentlyCreated) {
            Notifier::admins('تحديث يومي جديد', $user->name, route('admin.updates.show', $update), 'update');
        }

        return redirect()->route('updates.index')->with('success', 'تم إرسال التحديث اليومي');
    }

    public function show(Request $request, DailyUpdate $update)
    {
        abort_unless($update->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $update->load(['issue.logs.user', 'comments.user', 'attachments', 'user']);

        return view('employee.updates.show', compact('update'));
    }
}
