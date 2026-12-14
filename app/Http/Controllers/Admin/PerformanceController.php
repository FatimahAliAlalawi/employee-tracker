<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PerformanceReview;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\PerformanceService;
use Illuminate\Http\Request;

/** متابعة الأداء الشهري لجميع الموظفين + إدخال درجة الجودة (20%) */
class PerformanceController extends Controller
{
    public function index(Request $request, PerformanceService $service)
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month), 404);

        $rows = User::with('department')->where('role', 'employee')->where('is_active', true)->orderBy('name')->get()
            ->map(fn ($u) => ['user' => $u, 'data' => $service->forUser($u, $month)])
            ->sortByDesc(fn ($r) => $r['data']['total'])->values();

        $selected = $request->query('user') ? $rows->firstWhere('user.id', (int) $request->query('user')) : null;

        return view('admin.performance', compact('rows', 'month', 'selected'));
    }

    public function review(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'month' => 'required|date_format:Y-m',
            'quality_score' => 'required|integer|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);
        $r = PerformanceReview::updateOrCreate(['user_id' => $data['user_id'], 'month' => $data['month']], [
            'quality_score' => $data['quality_score'], 'notes' => $data['notes'] ?? null, 'reviewed_by' => $request->user()->id,
        ]);
        Audit::log('performance.reviewed', $r, "تقييم جودة {$data['month']}: {$data['quality_score']}", ['user_id' => $data['user_id']]);

        return back()->with('success', 'تم حفظ تقييم الجودة');
    }
}
