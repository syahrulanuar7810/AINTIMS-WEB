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
            if (!Schema::hasColumn('HR_0027', 'quiz_remarks')) {
                $table->string('quiz_remarks')->nullable()->after('quiz_score');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0027', function (Blueprint $table) {
            if (Schema::hasColumn('HR_0027', 'quiz_remarks')) {
                $table->dropColumn('quiz_remarks');
            }
        });
    }
};
