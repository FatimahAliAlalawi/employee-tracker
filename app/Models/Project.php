<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** المشروع: يجمع عدة مهام بتسلسل (Project Chain) */
class Project extends Model
{
    protected $guarded = ["id"];

    public function tasks() { return $this->hasMany(Task::class)->orderBy("chain_order"); }
    public function creator() { return $this->belongsTo(User::class, "created_by"); }

    /** نسبة الإنجاز = متوسط progress لمهام المشروع */
    public function progress(): int
    {
        return (int) round($this->tasks->avg("progress") ?? 0);
    }
}
