<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** القسم الإداري */
class Department extends Model
{
    protected $guarded = ["id"];

    public function users() { return $this->hasMany(User::class); }
}
