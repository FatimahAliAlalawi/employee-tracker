<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** إشعار داخلي لمستخدم */
class AppNotification extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["read_at" => "datetime"];

    public function user() { return $this->belongsTo(User::class); }
}
