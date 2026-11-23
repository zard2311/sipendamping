<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('egg_distributions', function (Blueprint $table) {
            $table->string('delivery_method', 50)->default('diantar_langsung')->after('quantity_given');
        });
    }

    public function down(): void
    {
        Schema::table('egg_distributions', function (Blueprint $table) {
            $table->dropColumn('delivery_method');
        });
    }
};
