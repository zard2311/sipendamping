<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('asn_profile_id')->constrained('asn_profiles')->cascadeOnDelete();
            $table->enum('target_type', ['child', 'pregnant_mother'])->default('child')->index();
            $table->unsignedBigInteger('target_id')->index();
            $table->date('assessment_date');
            
            // 28 butir pertanyaan & jawaban (status: ya/tidak/na, catatan)
            $table->json('answers')->nullable();
            
            // Rekapitulasi perkembangan fisik (BB/TB/LiLA/HB/Kepatuhan)
            $table->json('rekapitulasi')->nullable();
            
            // Temuan utama dan evaluasi
            $table->text('temuan_utama')->nullable();
            
            // Kendala yang dipilih (array checkbox) & catatan lainnya
            $table->json('kendala_options')->nullable();
            $table->string('kendala_lainnya')->nullable();
            
            // Kesepakatan tindak lanjut
            $table->text('tindak_lanjut')->nullable();
            
            // Pihak yang dilibatkan (array checkbox) & lainnya
            $table->json('pihak_terlibat')->nullable();
            $table->string('pihak_lainnya')->nullable();
            
            // Jadwal pemantauan selanjutnya
            $table->date('jadwal_berikutnya')->nullable();
            
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_assessments');
    }
};
