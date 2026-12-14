<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\HelpRequest;
use App\Models\Task;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\FileStore;
use App\Tracker\Notifier;
use App\Tracker\TaskService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * طلبات المساعدة والتعاون.
 * - الطلب يكون على مهمة يشارك فيها المرسل.
 * - النوع handover (تسليم الدور): عند قبول المستلم تُحوَّل مسؤولية المهمة إليه تلقائياً (TaskService::transfer).
 */
class HelpRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('employee.help', [
            'sent' => HelpRequest::with(['task', 'to', 'attachments'])->where('from_user_id', $user->id)->latest()->get(),
            'received' => HelpRequest::with(['task', 'from', 'attachments'])->where('to_user_id', $user->id)->latest()->get(),
            'tasks' => Task::forUser($user->id)->where('status', '!=', 'done')->get(),
            'colleagues' => User::where('id', '!=', $user->id)->where('is_active', true)->where('role', 'employee')->orderBy('name')->get(),
            'selectedTask' => $request->query('task'),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'task_id' => ['required', Rule::exists('task_members', 'task_id')->where('user_id', $user->id)],
            // نفس قائمة النموذج: موظف نشط غير المرسل (خلل سابق: كان يقبل أي حساب حتى المعطل)
            'to_user_id' => ['required', Rule::exists('users', 'id')->where('role', 'employee')->where('is_active', true), Rule::notIn([$user->id])],
            'type' => ['required', Rule::in(array_keys(HelpRequest::TYPES))],
            'details' => 'required|string|max:3000',
            'file' => 'nullable|' . FileStore::rule(),
        ], ['task_id.exists' => 'يجب أن تكون عضواً في المهمة'], ['to_user_id' => 'الموظف', 'details' => 'التفاصيل']);

        $help = HelpRequest::create([
            'task_id' => $data['task_id'],
            'from_user_id' => $user->id,
            'to_user_id' => $data['to_user_id'],
            'type' => $data['type'],
            'details' => $data['details'],
        ]);
        FileStore::attach($help, $request->file('file'));

        Notifier::send((int) $data['to_user_id'], 'طلب مساعدة: ' . HelpRequest::TYPES[$data['type']], $user->name . ' — ' . $help->task->title, route('help.index'), 'help', true);
        Audit::log('help.created', $help, 'طلب مساعدة على المهمة #' . $help->task_id);

        return back()->with('success', 'تم إرسال الطلب');
    }

    public function respond(Request $request, HelpRequest $help)
    {
        abort_unless($help->to_user_id === $request->user()->id, 403);
        $data = $request->validate([
            'status' => 'required|in:accepted,rejected,done',
            'response' => 'nullable|string|max:2000',
        ]);

        // الانتقالات المسموحة فقط: قيد الانتظار ⇒ قبول/رفض، ومقبول ⇒ تم.
        // (خلل سابق: طلب تسليم مرفوض كان يمكن قبوله لاحقاً فتنتقل المهمة)
        $allowed = ['pending' => ['accepted', 'rejected'], 'accepted' => ['done']];
        if (! in_array($data['status'], $allowed[$help->status] ?? [], true)) {
            return back()->with('error', 'لا يمكن تغيير حالة هذا الطلب الآن');
        }

        $help->update($data + ['responded_at' => now()]);

        // قبول طلب تسليم الدور ⇒ تحويل المسؤولية + إضافة المستلم كعضو
        if ($help->type === 'handover' && $data['status'] === 'accepted') {
            TaskService::transfer($help->task, $request->user()->id);
        } elseif ($data['status'] === 'accepted') {
            // المساعد يصبح عضواً في المهمة ليرى تفاصيلها
            $help->task->members()->syncWithoutDetaching([$request->user()->id => ['role' => 'member']]);
        }

        $labels = ['accepted' => 'قبول', 'rejected' => 'رفض', 'done' => 'إنجاز'];
        Notifier::send($help->from_user_id, 'تم ' . $labels[$data['status']] . ' طلب المساعدة', $help->task->title, route('help.index'), 'help');
        Audit::log('help.' . $data['status'], $help, 'رد على طلب مساعدة');

        return back()->with('success', 'تم حفظ الرد');
    }
}
