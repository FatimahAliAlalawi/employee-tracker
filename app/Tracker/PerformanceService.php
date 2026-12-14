<?php

namespace App\Tracker;

use App\Models\AttendanceRecord;
use App\Models\DailyUpdate;
use App\Models\LeaveRequest;
use App\Models\PerformanceReview;
use App\Models\SickLeave;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;

/**
 * حساب تقييم الأداء الشهري.
 *
 * النتيجة = المهام × 50% + الاستمرارية × 30% + الجودة × 20%
 *
 *  المهام (0..100):
 *    المهام التي تاريخ تسليمها داخل الشهر (أو اكتملت فيه) والموظف عضو فيها.
 *    مكتملة في موعدها = 1 ، مكتملة متأخرة = 0.5 ، غير مكتملة = progress/100 × 0.5
 *    لا توجد مهام في الشهر → 100 (لا يُعاقب الموظف).
 *
 *  الاستمرارية (0..100):
 *    50% نسبة أيام الحضور إلى أيام العمل المنقضية (يوم التأخير = 0.75)
 *    50% نسبة التحديثات اليومية المرسلة إلى أيام العمل المنقضية
 *    أيام العمل المطلوبة = أيام العمل من بداية الشهر (أو تاريخ الإضافة) حتى اليوم
 *                          ناقص أيام الإجازات السنوية/المرضية المعتمدة.
 *
 *  الجودة (0..100): الدرجة التي تضعها الإدارة في performance_reviews، وإن لم توجد = 0.
 */
class PerformanceService
{
    public const WEIGHTS = ['tasks' => 0.5, 'continuity' => 0.3, 'quality' => 0.2];

    public function forUser(User $user, string $month): array
    {
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $until = $end->isFuture() ? today() : $end; // لا نحتسب أياماً لم تأتِ بعد

        // --- المهام
        $tasks = Task::forUser($user->id)
            ->where(fn ($q) => $q->whereBetween('due_date', [$start, $end])->orWhereBetween('completed_at', [$start, $end]))
            ->get();

        $taskPoints = $tasks->sum(function (Task $t) {
            if ($t->status === 'done') {
                return (! $t->due_date || ($t->completed_at && $t->completed_at->lte($t->due_date->copy()->endOfDay()))) ? 1 : 0.5;
            }

            return ($t->progress / 100) * 0.5;
        });
        $tasksScore = $tasks->count() ? round($taskPoints / $tasks->count() * 100, 1) : 100.0;

        // --- الاستمرارية
        // النافذة تبدأ من تاريخ إضافة الموظف إن أُضيف خلال الشهر (لا يُحاسب على أيام قبل التحاقه)
        $from = $user->created_at && $user->created_at->gt($start) ? $user->created_at->copy()->startOfDay() : $start->copy();
        // أيام الإجازات المعتمدة (سنوية ومرضية) لا تُحسب ضمن الأيام المطلوبة
        // (خلل سابق: الإجازة النظامية كانت تخفض تقييم الموظف)
        $leaveDays = $this->approvedLeaveDays($user, $from, $until);
        $requiredDays = WorkCalendar::workingDaysBetween($from, $until) - count($leaveDays);
        $workDays = max(1, $requiredDays);

        // whereDate بدل whereBetween: SQLite يخزن "Y-m-d 00:00:00" فيسقط اليوم الأخير مع whereBetween
        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $until->toDateString())
            ->whereNotNull('check_in_at')->get()->groupBy(fn ($r) => $r->date->toDateString())
            ->reject(fn ($day, $date) => isset($leaveDays[$date]));
        $attendancePoints = $attendance->sum(fn ($day) => $day->contains('status', 'late') ? 0.75 : 1);
        $updatesCount = DailyUpdate::where('user_id', $user->id)
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $until->toDateString())->count();

        // لا أيام مطلوبة (كل الفترة إجازة أو الموظف أُضيف اليوم) ⇒ استمرارية كاملة
        $continuity = $requiredDays <= 0 ? 100.0
            : round((min(1, $attendancePoints / $workDays) * 50) + (min(1, $updatesCount / $workDays) * 50), 1);

        // --- الجودة
        $review = PerformanceReview::where('user_id', $user->id)->where('month', $month)->first();
        $quality = (float) ($review->quality_score ?? 0);

        $total = round($tasksScore * self::WEIGHTS['tasks'] + $continuity * self::WEIGHTS['continuity'] + $quality * self::WEIGHTS['quality'], 1);

        return [
            'month' => $month,
            'tasks' => $tasksScore,
            'tasks_count' => $tasks->count(),
            'tasks_done' => $tasks->where('status', 'done')->count(),
            'continuity' => $continuity,
            'work_days' => $workDays,
            'attendance_days' => $attendance->count(),
            'updates_count' => $updatesCount,
            'quality' => $quality,
            'quality_reviewed' => (bool) $review,
            'quality_notes' => $review?->notes,
            'total' => $total,
            'level' => self::level($total),
        ];
    }

    /** أيام العمل (كمفاتيح Y-m-d) المغطاة بإجازة سنوية أو مرضية معتمدة داخل النافذة */
    private function approvedLeaveDays(User $user, Carbon $from, Carbon $until): array
    {
        $days = [];
        $ranges = LeaveRequest::where('user_id', $user->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $until->toDateString())->whereDate('end_date', '>=', $from->toDateString())->get(['start_date', 'end_date'])
            ->concat(SickLeave::where('user_id', $user->id)->where('status', 'approved')
                ->whereDate('start_date', '<=', $until->toDateString())->whereDate('end_date', '>=', $from->toDateString())->get(['start_date', 'end_date']));

        foreach ($ranges as $r) {
            $a = $r->start_date->max($from);
            $b = $r->end_date->min($until);
            foreach (\Carbon\CarbonPeriod::create($a, $b) as $d) {
                if (WorkCalendar::isWorkDay($d)) {
                    $days[$d->toDateString()] = true;
                }
            }
        }

        return $days;
    }

    public static function level(float $score): array
    {
        return match (true) {
            $score >= 90 => ['ممتاز', 'success'],
            $score >= 75 => ['جيد جداً', 'info'],
            $score >= 60 => ['جيد', 'secondary'],
            $score >= 50 => ['مقبول', 'warning'],
            default => ['يحتاج تحسين', 'destructive'],
        };
    }
}
