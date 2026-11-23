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
        Schema::table('family_members', function (Blueprint $table) {
            $table->index('family_id', 'idx_family_members_family_id');
        });

        Schema::table('families', function (Blueprint $table) {
            $table->index('village_id', 'idx_families_village_id');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->index('family_id', 'idx_assignments_family_id');
        });

        Schema::table('assignment_items', function (Blueprint $table) {
            $table->index('assignment_id', 'idx_assignment_items_assignment_id');
            $table->index('child_id', 'idx_assignment_items_child_id');
            $table->index('pregnant_mother_id', 'idx_assignment_items_pregnant_mother_id');
        });

        Schema::table('villages', function (Blueprint $table) {
            $table->index('sub_district_id', 'idx_villages_sub_district_id');
        });

        Schema::table('sub_districts', function (Blueprint $table) {
            $table->index('district_id', 'idx_sub_districts_district_id');
        });

        Schema::table('asn_profiles', function (Blueprint $table) {
            $table->index('opd_id', 'idx_asn_profiles_opd_id');
            $table->index('jabatan_id', 'idx_asn_profiles_jabatan_id');
            $table->index('village_id', 'idx_asn_profiles_village_id');
            $table->index('sub_district_id', 'idx_asn_profiles_sub_district_id');
            $table->index('district_id', 'idx_asn_profiles_district_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asn_profiles', function (Blueprint $table) {
            $table->dropIndex('idx_asn_profiles_opd_id');
            $table->dropIndex('idx_asn_profiles_jabatan_id');
            $table->dropIndex('idx_asn_profiles_village_id');
            $table->dropIndex('idx_asn_profiles_sub_district_id');
            $table->dropIndex('idx_asn_profiles_district_id');
        });

        Schema::table('sub_districts', function (Blueprint $table) {
            $table->dropIndex('idx_sub_districts_district_id');
        });

        Schema::table('villages', function (Blueprint $table) {
            $table->dropIndex('idx_villages_sub_district_id');
        });

        Schema::table('assignment_items', function (Blueprint $table) {
            $table->dropIndex('idx_assignment_items_assignment_id');
            $table->dropIndex('idx_assignment_items_child_id');
            $table->dropIndex('idx_assignment_items_pregnant_mother_id');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropIndex('idx_assignments_family_id');
        });

        Schema::table('families', function (Blueprint $table) {
            $table->dropIndex('idx_families_village_id');
        });

        Schema::table('family_members', function (Blueprint $table) {
            $table->dropIndex('idx_family_members_family_id');
        });
    }
};
