<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/** سجل التدقيق: كل العمليات المهمة في النظام (يُكتب عبر App\Tracker\Audit::log) */
class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->action, fn ($q, $v) => $q->where('action', 'like', $v . '%'))
            ->when($request->date, fn ($q, $v) => $q->whereDate('created_at', $v))
            ->latest()->paginate(50)->withQueryString();

        return view('admin.audit', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(),
            // البادئات (task, employee, auth...) تُستخرج في PHP لتعمل مع MySQL و SQLite
            'actions' => AuditLog::query()->distinct()->pluck('action')->map(fn ($a) => explode('.', $a)[0])->unique()->sort()->values(),
        ]);
    }
}
