<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->enum('alert_type', ['danger_sign_critical', 'growth_faltering', 'severe_stunting', 'severe_kek', 'low_egg_compliance', 'visit_overdue'])->index();
            $table->enum('severity', ['green', 'yellow', 'red'])->default('yellow')->index();
            $table->string('title');
            $table->text('message');
            $table->boolean('is_resolved')->default(false)->index();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['assignment_id', 'is_resolved', 'severity']);
        });

        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->nullable()->constrained('alerts')->nullOnDelete();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->text('issue_description');
            $table->text('action_plan');
            $table->foreignId('assigned_to_user_id')->constrained('users')->cascadeOnDelete();
            $table->date('due_date')->index();
            $table->enum('status', ['open', 'in_progress', 'completed', 'cancelled'])->default('open')->index();
            $table->date('completion_date')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('clinical_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_id')->constrained('follow_ups')->cascadeOnDelete();
            $table->enum('target_type', ['mother', 'child'])->index();
            $table->unsignedBigInteger('target_id'); // ID of pregnant_mother or child
            $table->text('referral_reason');
            $table->string('target_facility_name');
            $table->date('referral_date')->index();
            $table->text('feedback_from_facility')->nullable();
            $table->enum('status', ['referred', 'arrived', 'treated', 'back_home'])->default('referred')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_referrals');
        Schema::dropIfExists('follow_ups');
        Schema::dropIfExists('alerts');
    }
};
