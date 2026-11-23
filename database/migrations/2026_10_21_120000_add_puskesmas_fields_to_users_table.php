<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('puskesmas_name')->nullable()->after('role');
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete()->after('puskesmas_name');
            $table->foreignId('sub_district_id')->nullable()->constrained('sub_districts')->nullOnDelete()->after('district_id');
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete()->after('sub_district_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['district_id']);
            $table->dropForeign(['sub_district_id']);
            $table->dropForeign(['village_id']);
            $table->dropColumn(['puskesmas_name', 'district_id', 'sub_district_id', 'village_id']);
        });
    }
};
