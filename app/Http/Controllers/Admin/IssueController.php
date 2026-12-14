<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Tracker\Audit;
use App\Tracker\Notifier;
use Illuminate\Http\Request;

/** إدارة المشكلات المبلغ عنها من التحديثات اليومية + سجل متابعتها (issue_logs) */
class IssueController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'open_all');
        $issues = Issue::with(['user.department', 'dailyUpdate'])
            ->when($status === 'open_all', fn ($q) => $q->where('status', '!=', 'resolved'))
            ->when(! in_array($status, ['open_all', 'all']), fn ($q) => $q->where('status', $status))
            ->when($request->severity, fn ($q, $v) => $q->where('severity', $v))
            ->orderByRaw("case severity when 'critical' then 0 when 'high' then 1 when 'medium' then 2 else 3 end")
            ->latest()->paginate(30)->withQueryString();

        return view('admin.issues.index', compact('issues', 'status'));
    }

    public function show(Issue $issue)
    {
        $issue->load(['user.department', 'logs.user', 'dailyUpdate.attachments']);

        return view('admin.issues.show', compact('issue'));
    }

    public function log(Request $request, Issue $issue)
    {
        $data = $request->validate(['note' => 'required|string|max:2000', 'status' => 'required|in:open,in_progress,resolved']);
        $issue->logs()->create($data + ['user_id' => $request->user()->id]);
        $issue->update(['status' => $data['status']]);
        Notifier::send($issue->user, 'تحديث على المشكلة التي أبلغت عنها', mb_substr($data['note'], 0, 120), $issue->daily_update_id ? route('updates.show', $issue->daily_update_id) : null, 'issue');
        Audit::log('issue.updated', $issue, 'متابعة مشكلة: ' . $data['status']);

        return back()->with('success', 'تم تحديث المشكلة');
    }
}
