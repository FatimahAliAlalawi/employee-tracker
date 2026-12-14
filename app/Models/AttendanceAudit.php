<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceAudit extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["old_values" => "array", "new_values" => "array"];
    public function user() { return $this->belongsTo(User::class); }
    public function record() { return $this->belongsTo(AttendanceRecord::class, "attendance_record_id"); }
}
