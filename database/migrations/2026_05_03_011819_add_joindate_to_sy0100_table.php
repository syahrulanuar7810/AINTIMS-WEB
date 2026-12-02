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
        // Create table if it doesn't exist
        if (!Schema::hasTable('sy_0100')) {
            Schema::create('sy_0100', function (Blueprint $table) {
                $table->string('EmpNo')->primary();
                $table->string('EmpName')->nullable();
                $table->string('Dept')->nullable();
                $table->string('Div')->nullable();
                $table->string('Post')->nullable();
                $table->date('JoinDate')->nullable();
                $table->string('Email')->nullable();
                $table->string('supercode')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('sy_0100', function (Blueprint $table) {
                if (!Schema::hasColumn('sy_0100', 'JoinDate')) {
                    $table->date('JoinDate')->nullable()->after('Post');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sy_0100', function (Blueprint $table) {
            $table->dropColumn('JoinDate');
        });
    }
};
