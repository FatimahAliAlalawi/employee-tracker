<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** طلب مساعدة أو تسليم دور بين موظفين على مهمة مشتركة */
class HelpRequest extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["responded_at" => "datetime"];

    public const TYPES = [
        "review" => "مراجعة العمل",
        "technical" => "مشكلة تقنية",
        "missing_data" => "بيانات ناقصة",
        "other" => "طلب آخر",
        "handover" => "تسليم / تحويل الدور",
    ];

    public function task() { return $this->belongsTo(Task::class); }
    public function from() { return $this->belongsTo(User::class, "from_user_id"); }
    public function to() { return $this->belongsTo(User::class, "to_user_id"); }
    public function attachments() { return $this->morphMany(Attachment::class, "attachable"); }
}
