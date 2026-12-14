<?php

namespace App\Console\Commands;

use App\Models\AttendanceRecord;
use App\Models\Task;
use App\Models\User;
use App\Tracker\Notifier;
use App\Tracker\WorkCalendar;
use Illuminate\Console\Command;

/**
 * الفحص الدوري الليلي (00:10):
 *  1) تسجيل "غائب" للموظفين النشطين الذين لم يسجلوا حضوراً أمس (إن كان يوم عمل ولا إجازة معتمدة).
 *  2) إشعار الإدارة بالمهام التي أصبحت متأخرة أمس (+ واتساب).
 * تشغيل يدوي: php artisan tracker:daily-check
 */
class DailyCheck extends Command
{
    protected $signature = 'tracker:daily-check';
    protected $description = 'تسجيل الغياب وفحص المهام المتأخرة';

    public function handle(): int
    {
        $y = today()->subDay();

        if (WorkCalendar::isWorkDay($y)) {
            $present = AttendanceRecord::whereDate('date', $y)->pluck('user_id');
            $onLeave = \App\Models\LeaveRequest::where('status', 'approved')->whereDate('start_date', '<=', $y)->whereDate('end_date', '>=', $y)->pluck('user_id')
                ->merge(\App\Models\SickLeave::where('status', 'approved')->whereDate('start_date', '<=', $y)->whereDate('end_date', '>=', $y)->pluck('user_id'));

            // فقط من أُضيف قبل اليوم المفحوص: لا يُسجَّل غياب لموظف أُضيف في ذلك اليوم أو بعده
            $absent = User::where('role', 'employee')->where('is_active', true)->whereNotIn('id', $present)->whereNotIn('id', $onLeave)
                ->whereDate('created_at', '<', $y->toDateString())->get();
            foreach ($absent as $u) {
                // $present يستثني كل من له سجل أمس، لذلك الإنشاء هنا آمن من تكرار UNIQUE
                AttendanceRecord::create([
                    'user_id' => $u->id, 'date' => $y->toDateString(), 'period' => $u->shift === 'evening' ? 'evening' : 'morning',
                    'status' => 'absent', 'note' => 'تسجيل تلقائي: لم يسجل حضوراً',
                ]);
            }
            $this->info('غياب: ' . $absent->count());
        }

        $newlyOverdue = Task::where('status', '!=', 'done')->whereDate('due_date', $y)->get();
        if ($newlyOverdue->count()) {
            Notifier::admins('مهام أصبحت متأخرة', $newlyOverdue->count() . ' مهمة: ' . $newlyOverdue->take(3)->pluck('title')->join('، '), route('admin.tasks.index', ['overdue' => 1]), 'task', true);
        }
        $this->info('متأخرة جديدة: ' . $newlyOverdue->count());

        return self::SUCCESS;
    }
}
