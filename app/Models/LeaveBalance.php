<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $guarded = ["id"];
    public function remaining(): float { return (float) $this->total_days - (float) $this->used_days; }
}
