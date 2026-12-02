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
        Schema::create('HR_0027', function (Blueprint $table) {
            $table->string('TRS')->index();
            $table->string('EmpNo')->index();
            $table->string('Status')->nullable();
            $table->primary(['TRS', 'EmpNo']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('HR_0027');
    }
};
