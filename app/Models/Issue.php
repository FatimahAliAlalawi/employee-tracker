<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** مشكلة مبلغ عنها */
class Issue extends Model
{
    protected $guarded = ["id"];
    protected $casts = ["needs_help" => "boolean"];

    public function user() { return $this->belongsTo(User::class); }
    public function dailyUpdate() { return $this->belongsTo(DailyUpdate::class); }
    public function logs() { return $this->hasMany(IssueLog::class)->latest(); }
}
