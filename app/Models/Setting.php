<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** إعداد نظام واحد (مفتاح/قيمة). الوصول عبر App\Tracker\Settings */
class Setting extends Model
{
    protected $primaryKey = "key";
    public $incrementing = false;
    protected $keyType = "string";
    protected $guarded = [];
    protected $casts = ["value" => "array"];
}
