<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv';

    public function up(): void
    {
        if (!Schema::connection($this->connection)->hasColumn('HR_0027', 'OJT_Score')) {
            Schema::connection($this->connection)->table('HR_0027', function (Blueprint $table) {
                $table->decimal('OJT_Score', 5, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('HR_0027', function (Blueprint $table) {
            $table->dropColumn('OJT_Score');
        });
    }
};
