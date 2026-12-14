<?php

namespace App\Tracker;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

/**
 * حفظ المرفقات بأمان.
 * - تُحفظ في القرص "local" ⇒ storage/app/private/attachments/YYYY/MM (خارج public، لا يمكن فتحها برابط مباشر).
 * - تُفتح فقط عبر route('attachments.show') الذي يتحقق من الصلاحية (AttachmentController).
 * - الامتدادات المسموحة في ALLOWED، والحجم الأقصى من إعداد max_upload_mb.
 */
class FileStore
{
    public const ALLOWED = 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt';

    /** قاعدة تحقق Laravel لاستخدامها في validate() */
    public static function rule(): string
    {
        return 'file|max:' . ((int) Settings::get('max_upload_mb') * 1024) . '|mimes:' . self::ALLOWED;
    }

    /** @param UploadedFile|UploadedFile[]|null $files */
    public static function attach(Model $owner, $files): void
    {
        foreach (array_filter(is_array($files) ? $files : [$files]) as $file) {
            $path = $file->store('attachments/' . now()->format('Y/m'), 'local');
            Attachment::create([
                'attachable_type' => $owner::class,
                'attachable_id' => $owner->getKey(),
                'user_id' => auth()->id(),
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }
}
