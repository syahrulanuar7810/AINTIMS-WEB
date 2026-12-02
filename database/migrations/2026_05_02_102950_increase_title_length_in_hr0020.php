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
        Schema::table('HR_0020', function (Blueprint $table) {
            $table->text('Title')->nullable()->change();
            $table->text('Venue')->nullable()->change();
            $table->text('Trainer')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0020', function (Blueprint $table) {
            $table->string('Title')->nullable()->change();
            $table->string('Venue')->nullable()->change();
            $table->string('Trainer')->nullable()->change();
        });
    }
};
