<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained('visits')->nullOnDelete();
            $table->date('measurement_date')->index();
            $table->unsignedInteger('age_in_months');
            $table->decimal('weight', 5, 2); // kg
            $table->decimal('height', 5, 2); // cm
            $table->decimal('head_circumference', 4, 2)->nullable(); // cm
            $table->decimal('arm_circumference', 4, 2)->nullable(); // LiLA cm
            $table->decimal('bb_u_zscore', 4, 2)->nullable();
            $table->decimal('tb_u_zscore', 4, 2)->nullable();
            $table->decimal('bb_tb_zscore', 4, 2)->nullable();
            $table->decimal('imt_u_zscore', 4, 2)->nullable();
            $table->enum('status_bb_u', ['berat_sangat_kurang', 'berat_kurang', 'normal', 'risiko_lebih'])->default('normal');
            $table->enum('status_tb_u', ['sangat_pendek', 'pendek', 'normal', 'tinggi'])->default('normal');
            $table->enum('status_bb_tb', ['gizi_buruk', 'gizi_kurang', 'gizi_baik', 'berisiko_gizi_lebih', 'gizi_lebih', 'obesitas'])->default('gizi_baik');
            $table->boolean('stunting_risk_indication')->default(false)->index();
            $table->boolean('wasting_risk_indication')->default(false)->index();
            $table->boolean('weight_faltering_detected')->default(false)->index();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['child_id', 'measurement_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_measurements');
    }
};
