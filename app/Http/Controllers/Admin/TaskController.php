<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\FileStore;
use App\Tracker\Notifier;
use App\Tracker\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * المهام في لوحة الإدارة:
 *  index      = متابعة المهام (تصفية شاملة)
 *  create/store = رفع مهمة جديدة (فردية أو جماعية؛ الجماعية = أكثر من عضو)
 *  show       = نفس صفحة الموظف مع $admin=true (إدارة الفريق والتعديل)
 *  submitted  = المهام المرسلة (بانتظار المراجعة) + آخر تحديثات الموظفين على المهام
 *  team       = إدارة الفريق: المهام المشتركة وأعضاؤها
 */
class TaskController extends Controller
{
    public function index(Request $request)
    {
        $q = Task::with(['owner', 'project', 'members'])
            ->when($request->q, fn ($q, $v) => $q->where('title', 'like', "%$v%"))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->priority, fn ($q, $v) => $q->where('priority', $v))
            ->when($request->project_id, fn ($q, $v) => $q->where('project_id', $v))
            ->when($request->user_id, fn ($q, $v) => $q->forUser((int) $v))
            ->when($request->department_id, fn ($q, $v) => $q->whereHas('members', fn ($m) => $m->where('department_id', $v)))
            ->when($request->boolean('overdue'), fn ($q) => $q->overdue());

        return view('admin.tasks.index', [
            'tasks' => $q->latest()->paginate(30)->withQueryString(),
            'counts' => Task::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'overdueCount' => Task::overdue()->count(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
            'projects' => Project::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.tasks.create', [
            'users' => User::with('department')->where('is_active', true)->where('role', 'employee')->orderBy('name')->get(),
            'projects' => Project::where('status', 'active')->orderBy('name')->get(),
            'projectId' => $request->query('project'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $task = DB::transaction(function () use ($data, $request) {
            $task = Task::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'],
                'start_date' => $data['start_date'] ?? today(),
                'due_date' => $data['due_date'] ?? null,
                'project_id' => $data['project_id'] ?? null,
                'chain_order' => isset($data['project_id']) ? Task::where('project_id', $data['project_id'])->max('chain_order') + 1 : 0,
                'created_by' => $request->user()->id,
            ]);
            TaskService::syncMembers($task, $data['members'], $data['owner_id'] ?? null);
            FileStore::attach($task, $request->file('files'));

            return $task;
        });

        Notifier::send($task->members, 'مهمة جديدة مسندة إليك', $task->title . ($task->due_date ? ' — التسليم ' . $task->due_date->format('Y-m-d') : ''), route('tasks.show', $task), 'task', true);
        Audit::log('task.created', $task, 'إنشاء مهمة: ' . $task->title, ['members' => $data['members']]);

        return redirect()->route('admin.tasks.show', $task)->with('success', 'تم إنشاء المهمة وإشعار الفريق');
    }

    public function show(Task $task)
    {
        $task->load(['members', 'owner', 'project', 'comments.user', 'history.user', 'checklist', 'attachments.user', 'helpRequests.from', 'helpRequests.to', 'creator']);

        return view('employee.tasks.show', ['task' => $task, 'admin' => true, 'projects' => Project::orderBy('name')->get()]);
    }

    /** تعديل بيانات المهمة الأساسية (الحقول المهمة تُسجل في السجل عبر TaskService) */
    public function update(Request $request, Task $task)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'priority' => 'required|in:low,medium,high,critical',
            'status' => 'required|in:todo,in_progress,review,done',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'project_id' => 'nullable|exists:projects,id',
        ]);
        TaskService::change($task, $data);
        Audit::log('task.updated', $task, 'تعديل مهمة: ' . $task->title);

        return back()->with('success', 'تم حفظ المهمة');
    }

    public function destroy(Task $task)
    {
        Audit::log('task.deleted', $task, 'حذف مهمة: ' . $task->title);
        // المرفقات متعددة الأشكال (بدون FK) ⇒ تُحذف ملفاتها وسجلاتها يدوياً: مرفقات المهمة + مرفقات طلبات المساعدة عليها
        $attachments = $task->attachments()->get()->concat(
            \App\Models\Attachment::where('attachable_type', \App\Models\HelpRequest::class)->whereIn('attachable_id', $task->helpRequests()->pluck('id'))->get()
        );
        foreach ($attachments as $a) {
            \Illuminate\Support\Facades\Storage::disk($a->disk)->delete($a->path);
            $a->delete();
        }
        $task->delete();

        return redirect()->route('admin.tasks.index')->with('success', 'تم حذف المهمة');
    }

    public function addMember(Request $request, Task $task)
    {
        $data = $request->validate(['user_id' => 'required|exists:users,id']);
        $task->members()->syncWithoutDetaching([$data['user_id'] => ['role' => 'member']]);
        $task->update(['is_shared' => $task->members()->count() > 1]);
        Notifier::send((int) $data['user_id'], 'تمت إضافتك إلى مهمة', $task->title, route('tasks.show', $task), 'task');
        Audit::log('task.member_added', $task, 'إضافة عضو #' . $data['user_id']);

        return back()->with('success', 'تمت إضافة العضو');
    }

    public function removeMember(Task $task, User $user)
    {
        if ($task->owner_id === $user->id) {
            return back()->with('error', 'لا يمكن إزالة المسؤول. حوّل المسؤولية أولاً.');
        }
        $task->members()->detach($user->id);
        $task->update(['is_shared' => $task->members()->count() > 1]);
        Audit::log('task.member_removed', $task, 'إزالة عضو: ' . $user->name);

        return back()->with('success', 'تمت إزالة العضو');
    }

    public function transfer(Request $request, Task $task)
    {
        $data = $request->validate(['user_id' => 'required|exists:users,id']);
        TaskService::transfer($task, (int) $data['user_id']);

        return back()->with('success', 'تم تحويل المسؤولية');
    }

    public function submitted()
    {
        return view('admin.tasks.submitted', [
            'review' => Task::with(['owner', 'members'])->where('status', 'review')->latest('updated_at')->get(),
            'recentComments' => TaskComment::with(['user', 'task'])->whereHas('user', fn ($q) => $q->where('role', 'employee'))->latest()->limit(30)->get(),
        ]);
    }

    public function team()
    {
        return view('admin.team', [
            'tasks' => Task::with(['members.department', 'owner', 'project'])->where('is_shared', true)->where('status', '!=', 'done')->latest()->get(),
            'workload' => User::where('role', 'employee')->where('is_active', true)
                ->withCount(['tasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', 'done')])
                ->orderByDesc('open_tasks_count')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'priority' => 'required|in:low,medium,high,critical',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'project_id' => 'nullable|exists:projects,id',
            'members' => 'required|array|min:1',
            'members.*' => 'exists:users,id',
            'owner_id' => 'nullable|in:' . implode(',', (array) $request->input('members', [0])),
            'files' => 'nullable|array',
            'files.*' => FileStore::rule(),
        ], ['owner_id.in' => 'المسؤول يجب أن يكون من الأعضاء المختارين'], ['title' => 'العنوان', 'members' => 'الموظفون', 'due_date' => 'تاريخ التسليم']);
    }
}
