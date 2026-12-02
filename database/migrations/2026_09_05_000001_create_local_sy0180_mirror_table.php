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
        if (!Schema::connection('mysql')->hasTable('SY_0180')) {
            Schema::connection('mysql')->create('SY_0180', function (Blueprint $table) {
                $table->string('CODE', 20)->primary();
                $table->string('CODENAME', 100)->nullable();
                $table->string('CATEGORY', 50)->nullable();
                $table->string('DOCCODE', 20)->nullable();
                $table->string('ADDUSER', 50)->nullable();
                $table->dateTime('ADDDATE')->nullable();
                $table->dateTime('ADDTIME')->nullable();
                $table->string('EDITUSER', 50)->nullable();
                $table->dateTime('EDITDATE')->nullable();
                $table->dateTime('EDITTIME')->nullable();
                $table->string('PIC', 50)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('mysql')->dropIfExists('SY_0180');
    }
};
