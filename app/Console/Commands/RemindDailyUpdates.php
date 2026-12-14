<?php

namespace App\Console\Commands;

use App\Models\AttendanceRecord;
use App\Models\DailyUpdate;
use App\Models\User;
use App\Tracker\Notifier;
use App\Tracker\WorkCalendar;
use Illuminate\Console\Command;

/**
 * يذكّر الموظفين الذين لم يرسلوا التحديث اليومي اليوم.
 * يُستثنى: أيام العطل، ومن لم يسجل حضوراً اليوم (غائب/إجازة).
 * تشغيل يدوي: php artisan tracker:remind-updates --force
 */
class RemindDailyUpdates extends Command
{
    protected $signature = 'tracker:remind-updates {--force : تجاهل شرط الحضور}';
    protected $description = 'تذكير الموظفين بإرسال التحديث اليومي';

    public function handle(): int
    {
        if (! WorkCalendar::isWorkDay(now())) {
            $this->info('اليوم ليس يوم عمل');

            return self::SUCCESS;
        }

        $done = DailyUpdate::whereDate('date', today())->pluck('user_id');
        $present = AttendanceRecord::whereDate('date', today())->whereNotNull('check_in_at')->pluck('user_id');

        $users = User::where('role', 'employee')->where('is_active', true)->whereNotIn('id', $done)
            ->when(! $this->option('force'), fn ($q) => $q->whereIn('id', $present))->get();

        Notifier::send($users, 'تذكير: التحديث اليومي', 'لم ترسل تحديثك اليومي بعد', route('updates.index'), 'reminder', true);
        $this->info('تم تذكير ' . $users->count() . ' موظف');

        return self::SUCCESS;
    }
}
