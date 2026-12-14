<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * التحديثات اليومية والمشكلات وتعليقات الإدارة وتقييم الجودة الشهري.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->text('achievements');
            $table->text('current_work')->nullable();
            $table->text('tomorrow_plan')->nullable();
            $table->boolean('has_problem')->default(false);
            $table->string('status', 20)->default('submitted'); // submitted | reviewed
            $table->timestamps();
            $table->unique(['user_id', 'date']); // تحديث واحد لكل موظف في اليوم
        });

        // المشكلات (تنشأ من التحديث اليومي)
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_update_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('description');
            $table->string('severity', 10)->default('medium'); // low | medium | high | critical
            $table->text('impact')->nullable();
            $table->boolean('needs_help')->default(false);
            $table->text('help_details')->nullable();
            $table->string('status', 20)->default('open'); // open | in_progress | resolved
            $table->timestamps();
        });

        Schema::create('issue_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->nullable();
            $table->text('note');
            $table->timestamps();
        });

        // ردود/ملاحظات الإدارة على التحديثات اليومية
        Schema::create('update_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_update_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // درجة جودة العمل الشهرية التي تضعها الإدارة (20% من التقييم)
        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('month', 7); // YYYY-MM
            $table->unsignedTinyInteger('quality_score')->default(0); // 0..100
            $table->text('notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'month']);
        });
    }

    public function down(): void
    {
        foreach (['performance_reviews', 'update_comments', 'issue_logs', 'issues', 'daily_updates'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
