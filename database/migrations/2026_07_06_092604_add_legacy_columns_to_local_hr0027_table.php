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
            if (!Schema::hasColumn('HR_0027', 'BudgetCategory')) {
                $table->string('BudgetCategory', 30)->nullable()->after('Status');
            }
            if (!Schema::hasColumn('HR_0027', 'Fee')) {
                $table->decimal('Fee', 10, 2)->nullable()->after('BudgetCategory');
            }
            if (!Schema::hasColumn('HR_0027', 'Year')) {
                $table->integer('Year')->nullable()->after('Fee');
            }
            if (!Schema::hasColumn('HR_0027', 'Notes')) {
                $table->string('Notes', 255)->nullable()->after('Year');
            }
            if (!Schema::hasColumn('HR_0027', 'Registered')) {
                $table->string('Registered', 3)->nullable()->default('NO')->after('Notes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0027', function (Blueprint $table) {
            $table->dropColumn(['BudgetCategory', 'Fee', 'Year', 'Notes', 'Registered']);
        });
    }
};
