<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** طلب استئذان */
class PermissionRequest extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["date" => "date", "reviewed_at" => "datetime"];
    public function user() { return $this->belongsTo(User::class); }
    public function reviewer() { return $this->belongsTo(User::class, "reviewed_by"); }
}
