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
        Schema::table('asn_profiles', function (Blueprint $table) {
            $table->text('domicile_address')->nullable()->after('village_id');
        });
    }

    public function down(): void
    {
        Schema::table('asn_profiles', function (Blueprint $table) {
            $table->dropColumn('domicile_address');
        });
    }
};
