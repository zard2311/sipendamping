<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('family_card_number', 30)->index(); // No. KK
            $table->string('head_of_family_name');
            $table->string('nik_head', 30)->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->text('address');
            $table->foreignId('village_id')->constrained('villages')->restrictOnDelete();
            $table->enum('economic_status', ['desil_1', 'desil_2', 'desil_3', 'desil_4', 'non_desil'])->default('desil_1');
            $table->boolean('is_poor_family')->default(true)->index();
            $table->enum('bpjs_status', ['pbi_apbn', 'pbi_apbd', 'mandiri', 'non_bpjs'])->default('pbi_apbn');
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->string('nik', 30)->unique();
            $table->string('name');
            $table->enum('relationship_status', ['ayah', 'ibu', 'anak', 'famili_lain']);
            $table->enum('gender', ['L', 'P']);
            $table->date('birth_date');
            $table->string('blood_type', 5)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_members');
        Schema::dropIfExists('families');
    }
};
