<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * تقارير المهام + تصدير CSV.
 * ملف CSV يبدأ بـ BOM (UTF-8) حتى يعرض Excel الحروف العربية بشكل صحيح.
 */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $tasks = $this->query($request)->get();

        $byEmployee = User::with('department')->where('role', 'employee')
            ->when($request->department_id, fn ($q, $v) => $q->where('department_id', $v))
            ->get()->map(function ($u) use ($tasks) {
                $mine = $tasks->filter(fn ($t) => $t->members->contains('id', $u->id));

                return [
                    'user' => $u,
                    'total' => $mine->count(),
                    'done' => $mine->where('status', 'done')->count(),
                    'open' => $mine->where('status', '!=', 'done')->count(),
                    'overdue' => $mine->filter->isOverdue()->count(),
                    'avg' => (int) round($mine->avg('progress') ?? 0),
                ];
            })->filter(fn ($r) => $r['total'] > 0)->sortByDesc('total')->values();

        return view('admin.reports', [
            'tasks' => $tasks,
            'byEmployee' => $byEmployee,
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $tasks = $this->query($request)->get();

        return response()->streamDownload(function () use ($tasks) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['#', 'المهمة', 'المشروع', 'الأولوية', 'الحالة', 'نسبة الإنجاز', 'البداية', 'التسليم', 'متأخرة', 'المسؤول', 'الأعضاء', 'تاريخ الإكمال']);
            foreach ($tasks as $t) {
                fputcsv($out, array_map([$this, 'safeCell'], [
                    $t->id, $t->title, $t->project?->name, $t->priorityLabel(), $t->statusLabel(), $t->progress . '%',
                    $t->start_date?->format('Y-m-d'), $t->due_date?->format('Y-m-d'), $t->isOverdue() ? 'نعم' : 'لا',
                    $t->owner?->name, $t->members->pluck('name')->join('، '), $t->completed_at?->format('Y-m-d H:i'),
                ]));
            }
            fclose($out);
        }, 'tasks-report-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * حماية من حقن الصيغ في Excel (CSV Injection): أي نص يبدأ بـ = + - @ يُسبق بفاصلة عليا
     * حتى يُعرض نصاً ولا يُنفَّذ كمعادلة عند فتح الملف.
     */
    private function safeCell($value)
    {
        return is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }

    private function query(Request $request)
    {
        return Task::with(['members', 'owner', 'project'])
            ->when($request->from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->status === 'overdue', fn ($q) => $q->overdue())
            ->when($request->status && $request->status !== 'overdue', fn ($q) => $q->where('status', $request->status))
            ->when($request->department_id, fn ($q, $v) => $q->whereHas('members', fn ($m) => $m->where('department_id', $v)))
            ->latest();
    }
}
