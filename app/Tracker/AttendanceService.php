<?php

namespace App\Tracker;

use App\Models\AttendanceAudit;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;

/**
 * منطق الحضور والانصراف.
 *
 * ترتيب التحقق عند تسجيل الحضور (أي رسالة خطأ يراها الموظف تأتي من هنا):
 *  1. اليوم يوم عمل؟                  → "اليوم ليس يوم عمل"
 *  2. تحديد الفترة (صباحية/مسائية)    → "لا توجد فترة دوام متاحة الآن"
 *  3. عنوان IP مسموح؟ (إن كان مفعلاً) → "عنوان الشبكة غير معتمد"
 *  4. الموقع ضمن النطاق؟ (إن كان مفعلاً) → "أنت خارج نطاق المنشأة"
 *  5. لم يسجل حضوراً لنفس الفترة مسبقاً
 *
 * كل محاولة (ناجحة أو مرفوضة) تُكتب في attendance_audits.
 */
class AttendanceService
{
    /** يرمي AttendanceException برسالة عربية عند الرفض */
    public function checkIn(User $user, ?float $lat, ?float $lng, ?string $ip): AttendanceRecord
    {
        $now = now();

        if (! WorkCalendar::isWorkDay($now)) {
            $this->reject($user, 'اليوم ليس يوم عمل رسمي', $ip);
        }

        $period = $this->resolvePeriod($user, $now);
        if (! $period) {
            $this->reject($user, 'لا توجد فترة دوام متاحة للتسجيل الآن', $ip);
        }

        $this->guardIp($user, $ip);
        $distance = $this->guardLocation($user, $lat, $lng, $ip);

        // لا يُسمح بحضور جديد وهناك فترة مفتوحة اليوم (موظف الفترتين نسي الانصراف من الصباحية)
        // (خلل سابق: كانت الفترة الأولى تبقى مفتوحة للأبد بساعات عمل = 0)
        $open = AttendanceRecord::where('user_id', $user->id)->whereDate('date', $now->toDateString())
            ->whereNotNull('check_in_at')->whereNull('check_out_at')->where('period', '!=', $period)->exists();
        if ($open) {
            $this->reject($user, 'سجّل الانصراف من الفترة السابقة أولاً', $ip);
        }

        // ملاحظة: البحث بـ whereDate وليس firstOrNew(['date' => ...]) لأن SQLite يخزن التاريخ "Y-m-d 00:00:00"
        // فلا تتطابق المقارنة النصية ويحدث خطأ UNIQUE عند المحاولة الثانية.
        $record = AttendanceRecord::where('user_id', $user->id)->whereDate('date', $now->toDateString())->where('period', $period)->first()
            ?? new AttendanceRecord(['user_id' => $user->id, 'date' => $now->toDateString(), 'period' => $period]);
        if ($record->check_in_at) {
            $this->reject($user, 'تم تسجيل حضورك لهذه الفترة مسبقاً', $ip);
        }

        [$start] = WorkCalendar::periodWindow($period, $now);
        $grace = (int) Settings::get('grace_minutes');
        $late = $now->gt($start->copy()->addMinutes($grace)) ? (int) $start->diffInMinutes($now) : 0;

        $record->fill([
            'check_in_at' => $now,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'check_in_distance' => $distance,
            'check_in_ip' => $ip,
            'late_minutes' => $late,
            'status' => $late > 0 ? 'late' : 'present',
        ])->save();

        $this->audit($record, $user, 'check_in', null, $record->only(['check_in_at', 'late_minutes', 'status']), null, $ip);

        if ($late > 0) {
            Notifier::admins('تأخر في الحضور', "{$user->name} تأخر {$late} دقيقة", route('admin.attendance.index'), 'attendance');
        }

        return $record;
    }

    public function checkOut(User $user, ?float $lat, ?float $lng, ?string $ip): AttendanceRecord
    {
        $now = now();
        $record = AttendanceRecord::where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->latest('check_in_at')
            ->first();

        if (! $record) {
            $this->reject($user, 'لا يوجد حضور مفتوح لتسجيل الانصراف', $ip);
        }

        $this->guardIp($user, $ip);
        $this->guardLocation($user, $lat, $lng, $ip);

        [, $end] = WorkCalendar::periodWindow($record->period, $now);
        $old = $record->only(['check_out_at', 'status']);

        $record->fill([
            'check_out_at' => $now,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'check_out_ip' => $ip,
            'worked_minutes' => (int) $record->check_in_at->diffInMinutes($now),
            // الانصراف المبكر لا يلغي حالة "متأخر" بل يُضاف كملاحظة
            'status' => $record->status === 'late' ? 'late' : ($now->lt($end) ? 'early_leave' : 'present'),
            'note' => $now->lt($end) ? trim(($record->note ?? '') . ' انصراف مبكر') : $record->note,
        ])->save();

        $this->audit($record, $user, 'check_out', $old, $record->only(['check_out_at', 'worked_minutes', 'status']), null, $ip);

        return $record;
    }

    /** تحديد الفترة: موظف الفترتين يُسجَّل في الفترة التي يقع فيها الوقت الحالي (مع ساعة قبل البداية) */
    public function resolvePeriod(User $user, Carbon $now): ?string
    {
        $candidates = $user->shift === 'both' ? ['morning', 'evening'] : [$user->shift];

        foreach ($candidates as $p) {
            [$start, $end] = WorkCalendar::periodWindow($p, $now);
            if ($now->between($start->copy()->subHour(), $end)) {
                return $p;
            }
        }

        // موظف فترة واحدة: نسمح بالتسجيل في أي وقت من اليوم ويُحسب التأخير
        return $user->shift === 'both' ? null : $user->shift;
    }

    /** المسافة بالمتر بين نقطتين (Haversine) */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function guardIp(User $user, ?string $ip): void
    {
        if (! Settings::get('ip_restriction_enabled')) {
            return;
        }
        $allowed = array_filter((array) Settings::get('allowed_ips'));
        if (! $allowed) {
            return; // تقييد مفعل بدون قائمة = لا تقييد (لتجنب قفل الجميع بالخطأ)
        }
        foreach ($allowed as $rule) {
            $rule = trim($rule);
            // يدعم IP كامل أو بادئة تنتهي بـ * مثل 192.168.1.*
            if ($ip === $rule || (str_ends_with($rule, '*') && str_starts_with((string) $ip, rtrim($rule, '*')))) {
                return;
            }
        }
        $this->reject($user, "عنوان الشبكة ({$ip}) غير معتمد لتسجيل الحضور", $ip);
    }

    private function guardLocation(User $user, ?float $lat, ?float $lng, ?string $ip): ?int
    {
        if (! Settings::get('geo_enabled')) {
            return ($lat && $lng) ? self::distance($lat, $lng, (float) Settings::get('office_lat'), (float) Settings::get('office_lng')) : null;
        }
        if (! $lat || ! $lng) {
            $this->reject($user, 'تعذر تحديد موقعك. فعّل خدمة الموقع في المتصفح', $ip);
        }

        $distance = self::distance($lat, $lng, (float) Settings::get('office_lat'), (float) Settings::get('office_lng'));
        $radius = (int) Settings::get('geo_radius');
        if ($distance > $radius) {
            $this->reject($user, "أنت خارج نطاق المنشأة ({$distance} م، المسموح {$radius} م)", $ip);
        }

        return $distance;
    }

    private function reject(User $user, string $message, ?string $ip): never
    {
        $this->audit(null, $user, 'rejected', null, null, $message, $ip);

        throw new AttendanceException($message);
    }

    public function audit(?AttendanceRecord $record, User $actor, string $action, ?array $old, ?array $new, ?string $note, ?string $ip): void
    {
        AttendanceAudit::create([
            'attendance_record_id' => $record?->id,
            'user_id' => $actor->id,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new ? array_map(fn ($v) => $v instanceof Carbon ? $v->toDateTimeString() : $v, $new) : null,
            'note' => $note,
            'ip' => $ip,
        ]);
    }
}
