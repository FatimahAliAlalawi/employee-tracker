<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * المستخدم: يمثل الموظف ومدير النظام معاً.
 * role = employee  → واجهة الموظف (/)
 * role = admin     → لوحة الإدارة (/admin)
 * role = super_admin → لوحة الإدارة + إدارة حسابات المديرين + الإعدادات
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    public const ROLES = ['employee' => 'موظف', 'admin' => 'مدير', 'super_admin' => 'مدير النظام'];
    public const SHIFTS = ['morning' => 'صباحية', 'evening' => 'مسائية', 'both' => 'الفترتين'];

    protected $guarded = ['id', 'password', 'remember_token'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed', // تشفير تلقائي عند الحفظ (bcrypt)
        ];
    }

    public const MAX_FAILED_LOGINS = 5;
    public const LOCK_MINUTES = 15;

    /**
     * يسجل محاولة دخول فاشلة، ويقفل الحساب 15 دقيقة بعد 5 محاولات متتالية.
     * مستخدمة في دخول الويب (AuthController) ودخول API (TrackerApiController::token)
     * (خلل سابق: API لم يكن يعدّ المحاولات فكان يمكن تخمين كلمة المرور بلا قفل)
     */
    public function registerFailedLogin(): void
    {
        $this->increment('failed_logins');
        if ($this->failed_logins >= self::MAX_FAILED_LOGINS) {
            $this->update(['locked_until' => now()->addMinutes(self::LOCK_MINUTES), 'failed_logins' => 0]);
            \App\Tracker\Audit::log('auth.locked', $this, 'قفل الحساب بعد محاولات فاشلة متكررة');
        }
    }

    public function isAdmin(): bool { return in_array($this->role, ['admin', 'super_admin'], true); }
    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }

    public function department() { return $this->belongsTo(Department::class); }
    public function tasks() { return $this->belongsToMany(Task::class, 'task_members')->withPivot('role')->withTimestamps(); }
    public function dailyUpdates() { return $this->hasMany(DailyUpdate::class); }
    public function attendance() { return $this->hasMany(AttendanceRecord::class); }
    public function leaveBalances() { return $this->hasMany(LeaveBalance::class); }
    public function appNotifications() { return $this->hasMany(AppNotification::class)->latest(); }

    /** يجلب رصيد الإجازة للسنة المطلوبة وينشئه تلقائياً بالقيمة الافتراضية من الإعدادات */
    public function leaveBalance(?int $year = null): LeaveBalance
    {
        $year ??= (int) now()->year;

        return $this->leaveBalances()->firstOrCreate(
            ['year' => $year],
            ['total_days' => (int) \App\Tracker\Settings::get('annual_leave_days', 30), 'used_days' => 0]
        );
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name));
        return mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1);
    }
}
