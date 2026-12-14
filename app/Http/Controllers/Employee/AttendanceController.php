<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Tracker\AttendanceService;
use App\Tracker\Settings;
use Illuminate\Http\Request;

/**
 * الحضور والانصراف للموظف.
 * check-in / check-out تُستدعى عبر fetch من resources/js/app.js (مكوّن attendance)
 * وترجع JSON. أخطاء الرفض تأتي من AttendanceService برمز 422 (انظر bootstrap/app.php).
 */
class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $records = AttendanceRecord::where('user_id', $request->user()->id)
            ->whereDate('date', '>=', today()->subDays(30))
            ->orderByDesc('date')->orderBy('period')->get();

        return view('employee.attendance', [
            'records' => $records,
            'today' => $records->filter(fn ($r) => $r->date->isToday()),
            'geo' => Settings::get('geo_enabled'),
        ]);
    }

    public function checkIn(Request $request, AttendanceService $service)
    {
        $data = $request->validate(['lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180']);
        $r = $service->checkIn($request->user(), $data['lat'] ?? null, $data['lng'] ?? null, $request->ip());

        return response()->json([
            'message' => $r->late_minutes ? 'تم تسجيل الحضور (متأخر ' . $r->late_minutes . ' دقيقة)' : 'تم تسجيل الحضور بنجاح',
            'record' => $r,
        ]);
    }

    public function checkOut(Request $request, AttendanceService $service)
    {
        $data = $request->validate(['lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180']);
        $r = $service->checkOut($request->user(), $data['lat'] ?? null, $data['lng'] ?? null, $request->ip());
        $h = intdiv($r->worked_minutes, 60) . ':' . str_pad((string) ($r->worked_minutes % 60), 2, '0', STR_PAD_LEFT);

        return response()->json(['message' => 'تم تسجيل الانصراف. مدة العمل ' . $h, 'record' => $r]);
    }
}
