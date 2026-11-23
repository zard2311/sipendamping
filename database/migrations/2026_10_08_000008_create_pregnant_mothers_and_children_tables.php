<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnant_mothers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_member_id')->unique()->constrained('family_members')->cascadeOnDelete();
            $table->date('hpht'); // Hari Pertama Haid Terakhir
            $table->date('hpl');  // Hari Perkiraan Lahir
            $table->unsignedInteger('gestational_age_weeks_init')->default(0);
            $table->unsignedInteger('pregnancy_number')->default(1); // Gravida
            $table->unsignedInteger('number_of_living_children')->default(0);
            $table->decimal('pre_pregnancy_weight', 5, 2)->nullable(); // kg
            $table->decimal('height', 5, 2)->nullable(); // cm
            $table->decimal('initial_lila', 5, 2)->nullable(); // cm
            $table->decimal('initial_hb', 4, 2)->nullable(); // g/dL
            $table->boolean('is_kek_indicator')->default(false)->index();
            $table->boolean('is_anemia_indicator')->default(false)->index();
            $table->text('chronic_disease_history')->nullable();
            $table->enum('status', ['pregnant', 'delivered', 'aborted', 'moved'])->default('pregnant')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_member_id')->unique()->constrained('family_members')->cascadeOnDelete();
            $table->decimal('birth_weight', 5, 2); // kg
            $table->decimal('birth_length', 5, 2); // cm
            $table->boolean('is_premature')->default(false);
            $table->unsignedInteger('gestational_age_at_birth')->nullable();
            $table->unsignedInteger('birth_order')->default(1);
            $table->string('delivery_place', 100)->nullable();
            $table->enum('immunization_status', ['lengkap', 'belum_lengkap', 'tidak_ada'])->default('belum_lengkap');
            $table->boolean('exclusive_breastfeeding')->default(true);
            $table->unsignedInteger('mpasi_start_age_months')->nullable();
            $table->enum('latest_stunting_status', ['normal', 'indikasi_stunting', 'stunting_berat'])->default('normal')->index();
            $table->enum('latest_wasting_status', ['normal', 'indikasi_wasting', 'wasting_berat'])->default('normal')->index();
            $table->enum('latest_underweight_status', ['normal', 'indikasi_underweight', 'gizi_buruk'])->default('normal')->index();
            $table->enum('latest_development_status', ['sesuai', 'meragukan', 'penyimpangan'])->default('sesuai')->index();
            $table->enum('overall_risk_level', ['low', 'medium', 'high'])->default('low')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
        Schema::dropIfExists('pregnant_mothers');
    }
};
