<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use App\Tracker\Notifier;
use App\Tracker\Settings;
use Illuminate\Console\Command;

/**
 * تذكير كل موظف بمهامه المتأخرة والقريبة من موعد التسليم (task_due_alert_days).
 * تشغيل يدوي: php artisan tracker:remind-tasks
 */
class RemindPendingTasks extends Command
{
    protected $signature = 'tracker:remind-tasks';
    protected $description = 'تذكير الموظفين بالمهام المتبقية والمتأخرة';

    public function handle(): int
    {
        $days = (int) Settings::get('task_due_alert_days');
        $count = 0;

        User::where('role', 'employee')->where('is_active', true)->each(function (User $u) use ($days, &$count) {
            $tasks = Task::forUser($u->id)->where('status', '!=', 'done')->whereNotNull('due_date')
                ->whereDate('due_date', '<=', today()->addDays($days))->get();
            if ($tasks->isEmpty()) {
                return;
            }
            $overdue = $tasks->filter->isOverdue()->count();
            $body = "لديك {$tasks->count()} مهمة مستحقة" . ($overdue ? " منها {$overdue} متأخرة" : '') . ': ' . $tasks->take(3)->pluck('title')->join('، ');
            Notifier::send($u, 'تذكير بالمهام', $body, route('tasks.index'), 'reminder', true);
            $count++;
        });

        $this->info("تم تذكير {$count} موظف");

        return self::SUCCESS;
    }
}
