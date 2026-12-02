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
        Schema::table('te_0001', function (Blueprint $table) {
            $table->string('trainer_type')->nullable()->after('tduration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('te_0001', function (Blueprint $table) {
            $table->dropColumn('trainer_type');
        });
    }
};
