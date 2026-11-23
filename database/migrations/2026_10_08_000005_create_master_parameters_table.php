<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_parameters', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50)->index(); // clinical_threshold, egg_compliance, quota, scoring_weight
            $table->string('param_key', 100)->unique();
            $table->text('param_value');
            $table->enum('value_type', ['integer', 'float', 'string', 'json', 'boolean'])->default('string');
            $table->string('label');
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_parameters');
    }
};
