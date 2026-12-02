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
            if (!Schema::hasColumn('HR_0026', 'BudgetCategory')) {
                $table->string('BudgetCategory', 30)->nullable()->after('OJTNo');
            }
            if (!Schema::hasColumn('HR_0026', 'TrainerFee')) {
                $table->decimal('TrainerFee', 10, 2)->nullable()->after('BudgetCategory');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0026', function (Blueprint $table) {
            $table->dropColumn(['BudgetCategory', 'TrainerFee']);
        });
    }
};
