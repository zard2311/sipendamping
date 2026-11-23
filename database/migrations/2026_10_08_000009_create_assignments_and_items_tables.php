<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asn_profile_id')->constrained('asn_profiles')->restrictOnDelete();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'transferred', 'completed'])->default('active')->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['asn_profile_id', 'status']);
        });

        Schema::create('assignment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->enum('target_type', ['child', 'pregnant_mother'])->index();
            $table->foreignId('child_id')->nullable()->constrained('children')->cascadeOnDelete();
            $table->foreignId('pregnant_mother_id')->nullable()->constrained('pregnant_mothers')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_items');
        Schema::dropIfExists('assignments');
    }
};
