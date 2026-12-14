<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** سطر في سجل تغييرات المهمة */
class TaskUpdate extends Model
{
    protected $guarded = ["id"];
    public function user() { return $this->belongsTo(User::class); }
}
