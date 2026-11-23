<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('egg_distributions', function (Blueprint $table) {
            $table->foreignId('child_id')->nullable()->change();
            $table->foreignId('pregnant_mother_id')->nullable()->after('child_id')->constrained('pregnant_mothers')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('egg_distributions', function (Blueprint $table) {
            $table->dropForeign(['pregnant_mother_id']);
            $table->dropColumn('pregnant_mother_id');
            $table->foreignId('child_id')->nullable(false)->change();
        });
    }
};
