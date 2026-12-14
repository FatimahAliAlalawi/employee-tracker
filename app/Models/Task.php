<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * المهمة (فردية أو جماعية).
 * - owner_id: المسؤول الرئيسي.
 * - members(): كل المشاركين (جدول task_members) ويشمل المسؤول.
 * - أي تغيير على الحالة/النسبة يُسجَّل في task_updates عبر App\Tracker\TaskService.
 */
class Task extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'is_shared' => 'boolean',
    ];

    public const PRIORITIES = ['low' => 'منخفض', 'medium' => 'متوسط', 'high' => 'مرتفع', 'critical' => 'حرج'];
    public const STATUSES = ['todo' => 'جديدة', 'in_progress' => 'قيد التنفيذ', 'review' => 'بانتظار المراجعة', 'done' => 'مكتملة'];

    public function project() { return $this->belongsTo(Project::class); }
    public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function members() { return $this->belongsToMany(User::class, 'task_members')->withPivot('role')->withTimestamps(); }
    public function comments() { return $this->hasMany(TaskComment::class)->latest(); }
    public function history() { return $this->hasMany(TaskUpdate::class)->latest(); }
    public function checklist() { return $this->hasMany(TaskChecklistItem::class)->orderBy('sort'); }
    public function attachments() { return $this->morphMany(Attachment::class, 'attachable'); }
    public function helpRequests() { return $this->hasMany(HelpRequest::class)->latest(); }

    /** المهام التي يشارك فيها مستخدم معين */
    public function scopeForUser(Builder $q, int $userId): Builder
    {
        return $q->whereHas('members', fn ($m) => $m->where('users.id', $userId));
    }

    /** المهام المتأخرة: تجاوزت تاريخ التسليم ولم تكتمل */
    public function scopeOverdue(Builder $q): Builder
    {
        return $q->where('status', '!=', 'done')->whereDate('due_date', '<', today());
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'done' && $this->due_date && $this->due_date->lt(today());
    }

    public function priorityLabel(): string { return self::PRIORITIES[$this->priority] ?? $this->priority; }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
