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
        Schema::table('assignments', function (Blueprint $table) {
            $table->string('validation_status', 20)->default('pending')->index()->after('notes');
            $table->string('validation_reason', 50)->nullable()->after('validation_status');
            $table->text('validation_notes')->nullable()->after('validation_reason');
            $table->timestamp('validated_at')->nullable()->after('validation_notes');
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete()->after('validated_at');
        });

        Schema::table('families', function (Blueprint $table) {
            $table->string('validation_status', 20)->default('pending')->index()->after('address');
            $table->string('validation_reason', 50)->nullable()->after('validation_status');
            $table->text('validation_notes')->nullable()->after('validation_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['validated_by']);
            $table->dropColumn([
                'validation_status',
                'validation_reason',
                'validation_notes',
                'validated_at',
                'validated_by',
            ]);
        });

        Schema::table('families', function (Blueprint $table) {
            $table->dropColumn([
                'validation_status',
                'validation_reason',
                'validation_notes',
            ]);
        });
    }
};
