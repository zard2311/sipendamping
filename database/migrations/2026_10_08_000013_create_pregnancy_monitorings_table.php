<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnancy_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnant_mother_id')->constrained('pregnant_mothers')->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained('visits')->nullOnDelete();
            $table->date('check_date')->index();
            $table->unsignedInteger('gestational_age_weeks');
            $table->decimal('weight', 5, 2); // kg
            $table->decimal('lila', 4, 2); // cm
            $table->unsignedInteger('systolic_bp')->nullable();
            $table->unsignedInteger('diastolic_bp')->nullable();
            $table->decimal('hb_level', 4, 2)->nullable();
            $table->unsignedInteger('anc_visit_number')->default(1);
            $table->unsignedInteger('iron_tablets_given')->default(0);
            $table->enum('iron_tablets_consumed_compliance', ['patuh', 'kurang_patuh', 'tidak_patuh'])->default('patuh');
            $table->boolean('is_kek_warning')->default(false)->index();
            $table->boolean('is_anemia_warning')->default(false)->index();
            $table->boolean('is_hypertension_warning')->default(false)->index();
            $table->text('clinical_notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pregnancy_monitorings');
    }
};
