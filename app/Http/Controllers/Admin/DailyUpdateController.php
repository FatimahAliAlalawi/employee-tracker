<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyUpdate;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\Notifier;
use Illuminate\Http\Request;

/** مراجعة التحديثات اليومية للموظفين + إضافة ردود (تظهر للموظف في "ردود الإدارة") */
class DailyUpdateController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->date('date') ?? today();
        $updates = DailyUpdate::with(['user.department', 'issue'])->withCount(['comments', 'attachments'])
            ->whereDate('date', $date)
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->boolean('problems'), fn ($q) => $q->where('has_problem', true))
            ->latest()->get();

        $missing = User::where('role', 'employee')->where('is_active', true)->whereNotIn('id', $updates->pluck('user_id'))->orderBy('name')->get();

        return view('admin.updates', compact('updates', 'missing', 'date'));
    }

    public function show(DailyUpdate $update)
    {
        $update->load(['issue.logs.user', 'comments.user', 'attachments', 'user']);

        return view('employee.updates.show', compact('update'));
    }

    public function comment(Request $request, DailyUpdate $update)
    {
        $data = $request->validate(['body' => 'required|string|max:3000']);
        $update->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $update->update(['status' => 'reviewed']);
        Notifier::send($update->user, 'رد جديد من الإدارة على تحديثك', mb_substr($data['body'], 0, 120), route('updates.show', $update), 'response', true);
        Audit::log('update.commented', $update, 'رد على تحديث ' . $update->user->name);

        return back()->with('success', 'تم إرسال الرد للموظف');
    }
}
