<?php

namespace App\Tracker;

use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * التقويم الوظيفي: أيام العمل والفترات.
 * أيام العمل تأتي من الإعداد work_days (أرقام Carbon: 0=الأحد .. 6=السبت).
 */
class WorkCalendar
{
    public const DAY_NAMES = [0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة', 6 => 'السبت'];

    public static function isWorkDay(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, array_map('intval', (array) Settings::get('work_days')), true);
    }

    /** عدد أيام العمل الفعلية بين تاريخين (شاملة الطرفين) مع استثناء العطل الأسبوعية */
    public static function workingDaysBetween(Carbon $from, Carbon $to): int
    {
        if ($to->lt($from)) {
            return 0;
        }

        $count = 0;
        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
            if (self::isWorkDay($day)) {
                $count++;
            }
        }

        return $count;
    }

    /** بداية ونهاية فترة دوام في تاريخ معين */
    public static function periodWindow(string $period, ?Carbon $date = null): array
    {
        $date ??= now();
        $start = Carbon::parse($date->toDateString() . ' ' . Settings::get($period . '_start'));
        $end = Carbon::parse($date->toDateString() . ' ' . Settings::get($period . '_end'));

        return [$start, $end];
    }
}
