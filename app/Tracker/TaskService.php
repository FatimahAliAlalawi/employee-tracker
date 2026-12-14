<?php

namespace App\Tracker;

use App\Models\Task;
use App\Models\TaskUpdate;
use App\Models\User;

/**
 * عمليات المهام التي تحتاج تسجيلاً في السجل وإشعارات.
 * لا تعدّل status/progress/owner مباشرة من الكنترولر؛ استخدم هذه الدوال.
 */
class TaskService
{
    /**
     * قاعدة "الموظف لا يعتمد الإكمال": يُستدعى من واجهة الموظف و API قبل change().
     * - موظف يختار done لمهمة غير مكتملة ⇒ تتحول إلى review.
     * - موظف يرسل done لمهمة مكتملة أصلاً (زر حفظ في صفحة المهمة) ⇒ تُتجاهل الحالة ولا تُعاد فتح المهمة.
     *   (خلل سابق: كانت المهمة المعتمدة ترجع "بانتظار المراجعة")
     */
    public static function employeeChanges(Task $task, array $data, User $actor): array
    {
        if (! $actor->isAdmin()) {
            if ($task->status === 'done') {
                // المهمة المعتمدة مقفلة على الموظف: لا يغير حالتها ولا نسبتها (الإدارة فقط تعيد فتحها)
                // (خلل سابق: سحبها في Kanban إلى عمود آخر كان يعيد فتحها)
                unset($data['status'], $data['progress']);
            } elseif (($data['status'] ?? null) === 'done') {
                $data['status'] = 'review';
            }
        }

        return array_filter($data, fn ($v) => $v !== null);
    }

    /** يحدث الحقول ويسجل كل تغيير في task_updates */
    public static function change(Task $task, array $changes, ?User $actor = null): Task
    {
        $actor ??= auth()->user();

        // قواعد الاتساق بين الحالة والنسبة
        if (($changes['status'] ?? null) === 'done') {
            $changes['progress'] = 100;
        } elseif (isset($changes['progress']) && (int) $changes['progress'] === 100 && ! isset($changes['status'])) {
            $changes['status'] = 'review';
        }

        foreach ($changes as $field => $value) {
            $old = $task->getOriginal($field);
            // التواريخ: الأصل Carbon ("2026-12-02 00:00:00") والقيمة الجديدة "2026-12-02" ⇒ نقارن بصيغة Y-m-d
            // (خلل سابق: كل حفظ كان يسجل تغييراً وهمياً في البداية والتسليم)
            if ($old instanceof \DateTimeInterface) {
                $old = $old->format('Y-m-d');
                $value = $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : null;
            }
            if ((string) $old === (string) $value) {
                continue;
            }
            $task->{$field} = $value;
            TaskUpdate::create([
                'task_id' => $task->id,
                'user_id' => $actor?->id,
                'field' => $field,
                'old_value' => $old instanceof \DateTimeInterface ? $old->format('Y-m-d') : $old,
                'new_value' => $value,
            ]);
        }

        if ($task->isDirty('status')) {
            $task->completed_at = $task->status === 'done' ? now() : null;
        }

        if ($task->isDirty()) {
            $task->save();
            self::notifyMembers($task, 'تحديث على مهمة', "{$actor?->name} حدّث المهمة: {$task->title}", $actor);
        }

        return $task;
    }

    /** يربط أعضاء بالمهمة ويحدد المسؤول الرئيسي */
    public static function syncMembers(Task $task, array $userIds, ?int $ownerId): void
    {
        $ownerId ??= $userIds[0] ?? null;
        $userIds = array_values(array_unique(array_filter(array_merge($userIds, [$ownerId]))));

        $sync = [];
        foreach ($userIds as $id) {
            $sync[(int) $id] = ['role' => (int) $id === (int) $ownerId ? 'owner' : 'member'];
        }
        $task->members()->sync($sync);
        $task->update(['owner_id' => $ownerId, 'is_shared' => count($sync) > 1]);
    }

    /** تحويل المسؤولية (تسليم الدور) */
    public static function transfer(Task $task, int $toUserId, ?User $actor = null): void
    {
        $from = $task->owner_id;
        $ids = $task->members()->pluck('users.id')->push($toUserId)->unique()->all();
        self::syncMembers($task, $ids, $toUserId);

        TaskUpdate::create([
            'task_id' => $task->id, 'user_id' => ($actor ?? auth()->user())?->id,
            'field' => 'owner_id', 'old_value' => $from, 'new_value' => $toUserId,
        ]);
        Notifier::send($toUserId, 'تم تحويل مهمة إليك', $task->title, route('tasks.show', $task), 'task');
        Audit::log('task.transferred', $task, "تحويل المهمة إلى المستخدم #{$toUserId}");
    }

    public static function notifyMembers(Task $task, string $title, string $body, ?User $except = null): void
    {
        $members = $task->members()->where('users.id', '!=', $except?->id ?? 0)->get();
        Notifier::send($members, $title, $body, route('tasks.show', $task), 'task');
    }
}
