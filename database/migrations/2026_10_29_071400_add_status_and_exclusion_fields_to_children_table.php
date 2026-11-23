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
        Schema::table('children', function (Blueprint $table) {
            $table->string('status', 30)->default('active')->index()->after('overall_risk_level');
            $table->string('exclusion_reason', 100)->nullable()->after('status');
            $table->text('exclusion_notes')->nullable()->after('exclusion_reason');
            $table->timestamp('excluded_at')->nullable()->after('exclusion_notes');
            $table->foreignId('excluded_by')->nullable()->constrained('users')->nullOnDelete()->after('excluded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->dropForeign(['excluded_by']);
            $table->dropColumn([
                'status',
                'exclusion_reason',
                'exclusion_notes',
                'excluded_at',
                'excluded_by',
            ]);
        });
    }
};
