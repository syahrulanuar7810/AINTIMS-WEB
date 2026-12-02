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
        Schema::table('HR_0027', function (Blueprint $table) {
            if (!Schema::hasColumn('HR_0027', 'OJT_Score')) {
                $table->decimal('OJT_Score', 5, 2)->nullable()->after('quiz_remarks');
            }
            if (!Schema::hasColumn('HR_0027', 'OJT_Status')) {
                $table->string('OJT_Status', 50)->nullable()->after('OJT_Score');
            }
            if (!Schema::hasColumn('HR_0027', 'OJT_Remarks')) {
                $table->text('OJT_Remarks')->nullable()->after('OJT_Status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0027', function (Blueprint $table) {
            if (Schema::hasColumn('HR_0027', 'OJT_Score')) {
                $table->dropColumn('OJT_Score');
            }
            if (Schema::hasColumn('HR_0027', 'OJT_Status')) {
                $table->dropColumn('OJT_Status');
            }
            if (Schema::hasColumn('HR_0027', 'OJT_Remarks')) {
                $table->dropColumn('OJT_Remarks');
            }
        });
    }
};
