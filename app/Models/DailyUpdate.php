<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** التحديث اليومي للموظف */
class DailyUpdate extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["date" => "date", "has_problem" => "boolean"];

    public function user() { return $this->belongsTo(User::class); }
    public function issue() { return $this->hasOne(Issue::class); }
    public function comments() { return $this->hasMany(UpdateComment::class)->latest(); }
    public function attachments() { return $this->morphMany(Attachment::class, "attachable"); }
}
