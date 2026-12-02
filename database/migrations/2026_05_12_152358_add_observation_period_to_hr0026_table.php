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
        Schema::table('HR_0026', function (Blueprint $table) {
            $table->integer('observation_period')->nullable()->after('TEE_Status')->comment('Observation period in months');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0026', function (Blueprint $table) {
            $table->dropColumn('observation_period');
        });
    }
};
