<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ملف مرفق (يُحفظ في storage/app/private ولا يُفتح إلا عبر AttachmentController) */
class Attachment extends Model
{
    protected $guarded = ["id"];

    public function attachable() { return $this->morphTo(); }
    public function user() { return $this->belongsTo(User::class); }

    public function humanSize(): string
    {
        $s = $this->size;
        return $s > 1048576 ? round($s / 1048576, 1) . " MB" : max(1, round($s / 1024)) . " KB";
    }
}
