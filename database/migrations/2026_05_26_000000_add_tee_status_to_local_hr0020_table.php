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
        if (Schema::hasTable('HR_0020') && !Schema::hasColumn('HR_0020', 'TEE_Status')) {
            Schema::table('HR_0020', function (Blueprint $table) {
                $table->string('TEE_Status')->nullable()->after('Status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('HR_0020') && Schema::hasColumn('HR_0020', 'TEE_Status')) {
            Schema::table('HR_0020', function (Blueprint $table) {
                $table->dropColumn('TEE_Status');
            });
        }
    }
};
