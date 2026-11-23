<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('development_milestones', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('age_group_months')->index(); // 3, 6, 9, 12, 18, 24, 36, 48, 60
            $table->enum('domain', ['gross_motor', 'fine_motor', 'language', 'social_emotional', 'cognitive', 'independence']);
            $table->string('question_text');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('child_developments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained('visits')->nullOnDelete();
            $table->date('test_date')->index();
            $table->unsignedInteger('age_in_months');
            $table->unsignedInteger('total_passed')->default(0);
            $table->unsignedInteger('total_tested')->default(0);
            $table->enum('result_status', ['sesuai', 'meragukan', 'penyimpangan'])->default('sesuai')->index();
            $table->text('eval_recommendation')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('child_development_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_development_id')->constrained('child_developments')->cascadeOnDelete();
            $table->foreignId('milestone_id')->constrained('development_milestones')->restrictOnDelete();
            $table->boolean('is_passed')->default(true);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_development_details');
        Schema::dropIfExists('child_developments');
        Schema::dropIfExists('development_milestones');
    }
};
