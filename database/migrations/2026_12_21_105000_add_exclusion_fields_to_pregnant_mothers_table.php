<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pregnant_mothers', function (Blueprint $table) {
            if (!Schema::hasColumn('pregnant_mothers', 'exclusion_reason')) {
                $table->string('exclusion_reason', 150)->nullable()->after('status');
            }
            if (!Schema::hasColumn('pregnant_mothers', 'exclusion_notes')) {
                $table->text('exclusion_notes')->nullable()->after('exclusion_reason');
            }
            if (!Schema::hasColumn('pregnant_mothers', 'excluded_at')) {
                $table->timestamp('excluded_at')->nullable()->after('exclusion_notes');
            }
            if (!Schema::hasColumn('pregnant_mothers', 'excluded_by')) {
                $table->foreignId('excluded_by')->nullable()->constrained('users')->nullOnDelete()->after('excluded_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pregnant_mothers', function (Blueprint $table) {
            if (Schema::hasColumn('pregnant_mothers', 'excluded_by')) {
                $table->dropForeign(['excluded_by']);
            }
            $cols = array_filter([
                Schema::hasColumn('pregnant_mothers', 'exclusion_reason') ? 'exclusion_reason' : null,
                Schema::hasColumn('pregnant_mothers', 'exclusion_notes') ? 'exclusion_notes' : null,
                Schema::hasColumn('pregnant_mothers', 'excluded_at') ? 'excluded_at' : null,
                Schema::hasColumn('pregnant_mothers', 'excluded_by') ? 'excluded_by' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
