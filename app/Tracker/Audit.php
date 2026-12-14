<?php

namespace App\Tracker;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * كاتب سجل التدقيق.
 * الاستخدام: Audit::log('task.created', $task, 'إنشاء مهمة ...', ['extra' => 1]);
 * أسماء العمليات (action) بصيغة "الكيان.الفعل" لتسهيل البحث والتصفية.
 */
class Audit
{
    public static function log(string $action, ?Model $subject = null, ?string $description = null, array $meta = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
