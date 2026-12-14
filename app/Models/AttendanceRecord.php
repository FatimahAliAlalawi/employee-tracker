<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** سجل حضور/انصراف لفترة واحدة */
class AttendanceRecord extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["date" => "date", "check_in_at" => "datetime", "check_out_at" => "datetime"];

    public function user() { return $this->belongsTo(User::class); }
    public function audits() { return $this->hasMany(AttendanceAudit::class)->latest(); }
}
