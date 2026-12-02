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
            if (!Schema::hasColumn('HR_0026', 'CancelReason')) {
                $table->string('CancelReason')->nullable()->after('Status');
            }
            if (!Schema::hasColumn('HR_0026', 'PostponedDate')) {
                $table->date('PostponedDate')->nullable()->after('CancelReason');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0026', function (Blueprint $table) {
            if (Schema::hasColumn('HR_0026', 'CancelReason')) {
                $table->dropColumn('CancelReason');
            }
            if (Schema::hasColumn('HR_0026', 'PostponedDate')) {
                $table->dropColumn('PostponedDate');
            }
        });
    }
};
