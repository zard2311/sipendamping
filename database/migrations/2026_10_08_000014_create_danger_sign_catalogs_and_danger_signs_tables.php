<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danger_sign_catalogs', function (Blueprint $table) {
            $table->id();
            $table->enum('target_type', ['mother', 'child'])->index();
            $table->string('sign_code', 50)->unique();
            $table->string('sign_name');
            $table->enum('severity_level', ['critical', 'high', 'moderate'])->default('critical');
            $table->text('guidance_action'); // Petunjuk darurat bagi ASN
            $table->timestamps();
        });

        Schema::create('danger_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->enum('target_type', ['mother', 'child'])->index();
            $table->foreignId('child_id')->nullable()->constrained('children')->cascadeOnDelete();
            $table->foreignId('pregnant_mother_id')->nullable()->constrained('pregnant_mothers')->cascadeOnDelete();
            $table->foreignId('catalog_id')->constrained('danger_sign_catalogs')->restrictOnDelete();
            $table->timestamp('reported_at');
            $table->text('notes')->nullable();
            $table->enum('status', ['unhandled', 'handled', 'referred'])->default('unhandled')->index();
            $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('danger_signs');
        Schema::dropIfExists('danger_sign_catalogs');
    }
};
