<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** رد/ملاحظة الإدارة على تحديث يومي */
class UpdateComment extends Model
{
    protected $guarded = ["id"];
    public function user() { return $this->belongsTo(User::class); }
    public function dailyUpdate() { return $this->belongsTo(DailyUpdate::class); }
}
