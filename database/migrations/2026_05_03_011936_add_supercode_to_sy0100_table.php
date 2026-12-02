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
        Schema::table('sy_0100', function (Blueprint $table) {
            if (!Schema::hasColumn('sy_0100', 'supercode')) {
                $table->string('supercode')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sy_0100', function (Blueprint $table) {
            $table->dropColumn('supercode');
        });
    }
};
