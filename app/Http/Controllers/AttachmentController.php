<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\DailyUpdate;
use App\Models\HelpRequest;
use App\Models\SickLeave;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * فتح المرفقات بعد التحقق من الصلاحية.
 * القاعدة: المدير يفتح أي مرفق. الموظف يفتح مرفقاً إذا:
 *  - هو من رفعه، أو
 *  - المرفق على مهمة هو عضو فيها، أو
 *  - المرفق على طلب مساعدة هو طرف فيه، أو
 *  - المرفق على تحديثه اليومي / إجازته المرضية.
 * إذا ظهر 404 مع وجود السجل: الملف حُذف من storage/app/private.
 */
class AttachmentController extends Controller
{
    public function show(Request $request, Attachment $attachment)
    {
        $user = $request->user();
        abort_unless($this->canView($user, $attachment), 403, 'لا تملك صلاحية فتح هذا المرفق');
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404, 'الملف غير موجود على الخادم');

        $inline = str_starts_with((string) $attachment->mime, 'image/') || $attachment->mime === 'application/pdf';

        return $inline
            ? Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name)
            : Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    private function canView($user, Attachment $a): bool
    {
        if ($user->isAdmin() || $a->user_id === $user->id) {
            return true;
        }
        $owner = $a->attachable;

        return match (true) {
            $owner instanceof Task => $owner->members()->where('users.id', $user->id)->exists(),
            $owner instanceof HelpRequest => in_array($user->id, [$owner->from_user_id, $owner->to_user_id], true),
            $owner instanceof DailyUpdate, $owner instanceof SickLeave => $owner->user_id === $user->id,
            default => false,
        };
    }
}
