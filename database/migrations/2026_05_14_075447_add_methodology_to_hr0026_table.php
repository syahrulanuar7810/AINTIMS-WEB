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
            $table->string('methodology')->nullable()->default('On the job observation')->after('TEE_Status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0026', function (Blueprint $table) {
            $table->dropColumn('methodology');
        });
    }
};
