<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\Notifier;
use App\Tracker\TaskService;
use Illuminate\Http\Request;

/**
 * المشاريع وسلسلة المهام (Project Chain).
 * - ترتيب السلسلة = tasks.chain_order (يُبدل بين مهمتين متجاورتين عند move up/down).
 * - فك الارتباط يجعل project_id = NULL ولا يحذف المهمة.
 * - نسبة إنجاز المشروع = متوسط progress لمهامه (Project::progress()).
 */
class ProjectController extends Controller
{
    public function index()
    {
        return view('admin.projects.index', ['projects' => Project::with('tasks')->withCount('tasks')->latest()->get()]);
    }

    public function store(Request $request)
    {
        $p = Project::create($request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:5000']) + ['created_by' => $request->user()->id]);
        Audit::log('project.created', $p, 'إنشاء مشروع: ' . $p->name);

        return redirect()->route('admin.projects.show', $p)->with('success', 'تم إنشاء المشروع');
    }

    public function show(Project $project)
    {
        $project->load('tasks.members', 'tasks.owner');

        return view('admin.projects.show', [
            'project' => $project,
            'unlinked' => Task::whereNull('project_id')->where('status', '!=', 'done')->orderBy('title')->get(),
            'users' => User::where('is_active', true)->where('role', 'employee')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $project->update($request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:5000', 'status' => 'required|in:active,completed,archived']));
        Audit::log('project.updated', $project, 'تعديل مشروع: ' . $project->name);

        return back()->with('success', 'تم حفظ المشروع');
    }

    public function destroy(Project $project)
    {
        Audit::log('project.deleted', $project, 'حذف مشروع: ' . $project->name);
        $project->delete(); // المهام تبقى (project_id ⇒ NULL)

        return redirect()->route('admin.projects.index')->with('success', 'تم حذف المشروع وفك ارتباط مهامه');
    }

    /** إنشاء مهمة مشتركة مباشرة داخل المشروع */
    public function createTask(Request $request, Project $project)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,medium,high,critical',
            'due_date' => 'nullable|date',
            'members' => 'required|array|min:1',
            'members.*' => 'exists:users,id',
        ]);
        $task = Task::create([
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'priority' => $data['priority'],
            'start_date' => today(), 'due_date' => $data['due_date'] ?? null, 'project_id' => $project->id,
            'chain_order' => $this->nextOrder($project), 'created_by' => $request->user()->id,
        ]);
        TaskService::syncMembers($task, $data['members'], null);
        Notifier::send($task->members, 'مهمة جديدة في مشروع ' . $project->name, $task->title, route('tasks.show', $task), 'task', true);
        Audit::log('task.created', $task, 'إنشاء مهمة في مشروع ' . $project->name);

        return back()->with('success', 'تمت إضافة المهمة إلى المشروع');
    }

    public function link(Request $request, Project $project)
    {
        $data = $request->validate(['task_id' => 'required|exists:tasks,id']);
        Task::whereKey($data['task_id'])->update(['project_id' => $project->id, 'chain_order' => $this->nextOrder($project)]);
        Audit::log('project.task_linked', $project, 'ربط مهمة #' . $data['task_id']);

        return back()->with('success', 'تم ربط المهمة');
    }

    public function unlink(Project $project, Task $task)
    {
        abort_unless($task->project_id === $project->id, 404);
        $task->update(['project_id' => null, 'chain_order' => 0]);
        Audit::log('project.task_unlinked', $project, 'فك ارتباط مهمة: ' . $task->title);

        return back()->with('success', 'تم فك ارتباط المهمة');
    }

    /**
     * الترتيب التالي في السلسلة. نستخدم Task::where وليس $project->tasks() لأن العلاقة فيها orderBy،
     * و MAX() مع ORDER BY قد يرفضه MySQL في الوضع الصارم (ONLY_FULL_GROUP_BY).
     */
    private function nextOrder(Project $project): int
    {
        return (int) Task::where('project_id', $project->id)->max('chain_order') + 1;
    }

    public function move(Project $project, Task $task, string $dir)
    {
        $tasks = $project->tasks()->get()->values();
        // إعادة ترقيم متسلسل أولاً لتفادي التكرار
        $tasks->each(fn ($t, $i) => $t->chain_order !== $i + 1 ? $t->update(['chain_order' => $i + 1]) : null);
        $idx = $tasks->search(fn ($t) => $t->id === $task->id);
        $swap = $tasks[$dir === 'up' ? $idx - 1 : $idx + 1] ?? null;
        if ($swap) {
            [$a, $b] = [$task->fresh()->chain_order, $swap->fresh()->chain_order];
            $task->update(['chain_order' => $b]);
            $swap->update(['chain_order' => $a]);
        }

        return back();
    }
}
