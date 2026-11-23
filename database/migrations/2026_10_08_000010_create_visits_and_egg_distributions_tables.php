<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->date('visit_date')->index();
            $table->enum('visit_type', ['home_visit', 'health_facility', 'online', 'admin_check'])->default('home_visit');
            $table->text('general_condition');
            $table->text('identified_problems')->nullable();
            $table->text('action_taken')->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->timestamps();
        });

        Schema::create('egg_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('distribution_date')->index();
            $table->unsignedInteger('quantity_given')->default(2);
            $table->boolean('is_consumed_reported')->default(true);
            $table->string('proof_photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['assignment_id', 'distribution_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egg_distributions');
        Schema::dropIfExists('visits');
    }
};
