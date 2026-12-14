<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** طلب إجازة مرضية (التقرير الطبي في attachments) */
class SickLeave extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["start_date" => "date", "end_date" => "date", "reviewed_at" => "datetime"];
    public function user() { return $this->belongsTo(User::class); }
    public function reviewer() { return $this->belongsTo(User::class, "reviewed_by"); }
    public function attachments() { return $this->morphMany(Attachment::class, "attachable"); }
}
