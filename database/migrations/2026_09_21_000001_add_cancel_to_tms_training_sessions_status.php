<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE tms_training_sessions 
            MODIFY COLUMN status ENUM('PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED', 'CANCEL', 'POSTPONED') NOT NULL DEFAULT 'PLANNED'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE tms_training_sessions 
            MODIFY COLUMN status ENUM('PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED', 'POSTPONED') NOT NULL DEFAULT 'PLANNED'
        ");
    }
};
