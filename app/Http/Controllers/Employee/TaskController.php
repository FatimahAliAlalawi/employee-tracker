<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\FileStore;
use App\Tracker\Notifier;
use App\Tracker\TaskService;
use Illuminate\Http\Request;

/**
 * مهام الموظف (المهام الأسبوعية).
 * الموظف يرى فقط المهام التي هو عضو فيها (scope forUser). المدير يرى أي مهمة.
 * عرض القائمة أو Kanban: ?view=list | ?view=kanban
 */
class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $view = $request->query('view', 'list') === 'kanban' ? 'kanban' : 'list';
        $filter = $request->query('filter', 'current'); // current | overdue | done | all

        $q = Task::forUser($user->id)->with(['owner', 'project', 'members']);
        match ($filter) {
            'overdue' => $q->overdue(),
            'done' => $q->where('status', 'done'),
            'all' => null,
            // الحالية = غير المكتملة (تشمل المهام السابقة غير المكتملة)
            default => $q->where('status', '!=', 'done'),
        };

        $tasks = $q->orderByRaw("case priority when 'critical' then 0 when 'high' then 1 when 'medium' then 2 else 3 end")
            ->orderBy('due_date')->get();

        return view('employee.tasks.index', compact('tasks', 'view', 'filter'));
    }

    public function show(Request $request, Task $task)
    {
        $this->authorizeTask($request->user(), $task);
        $task->load(['members', 'owner', 'project', 'comments.user', 'history.user', 'checklist', 'attachments.user', 'helpRequests.from', 'helpRequests.to']);

        return view('employee.tasks.show', compact('task'));
    }

    /** تحديث الحالة/النسبة. يقبل JSON (من Kanban) أو نموذج عادي */
    public function status(Request $request, Task $task)
    {
        $this->authorizeTask($request->user(), $task);
        $data = $request->validate([
            'status' => 'nullable|in:' . implode(',', array_keys(Task::STATUSES)),
            'progress' => 'nullable|integer|min:0|max:100',
        ]);

        // الموظف لا يعتمد "مكتملة" بنفسه — القاعدة كاملة في TaskService::employeeChanges
        $before = $task->status;
        TaskService::change($task, TaskService::employeeChanges($task, $data, $request->user()));

        // إشعار الإدارة فقط عند الانتقال الفعلي إلى "بانتظار المراجعة" (وليس عند كل حفظ)
        if ($task->status === 'review' && $before !== 'review') {
            Notifier::admins('مهمة بانتظار المراجعة', $task->title . ' — ' . $request->user()->name, route('admin.tasks.show', $task), 'task');
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'تم التحديث', 'task' => $task->fresh()])
            : back()->with('success', 'تم تحديث المهمة');
    }

    public function comment(Request $request, Task $task)
    {
        $this->authorizeTask($request->user(), $task);
        $data = $request->validate(['body' => 'required|string|max:3000']);
        $task->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        TaskService::notifyMembers($task, 'تعليق جديد على مهمة', $request->user()->name . ': ' . mb_substr($data['body'], 0, 80), $request->user());

        return back()->with('success', 'تمت إضافة التعليق');
    }

    public function attach(Request $request, Task $task)
    {
        $this->authorizeTask($request->user(), $task);
        $request->validate(['files' => 'required|array|max:10', 'files.*' => FileStore::rule()]);
        FileStore::attach($task, $request->file('files'));
        Audit::log('task.attachment', $task, 'رفع مرفقات على المهمة');

        return back()->with('success', 'تم رفع المرفقات');
    }

    public function addChecklist(Request $request, Task $task)
    {
        $this->authorizeTask($request->user(), $task);
        $data = $request->validate(['title' => 'required|string|max:255']);
        $task->checklist()->create(['title' => $data['title'], 'sort' => $task->checklist()->count()]);

        return back();
    }

    public function toggleChecklist(Request $request, Task $task, TaskChecklistItem $item)
    {
        $this->authorizeTask($request->user(), $task);
        abort_unless($item->task_id === $task->id, 404);
        $item->update(['is_done' => ! $item->is_done]);

        return back();
    }

    private function authorizeTask(User $user, Task $task): void
    {
        abort_unless($user->isAdmin() || $task->members()->where('users.id', $user->id)->exists(), 403, 'لست عضواً في هذه المهمة');
    }
}
