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
        // SY_0100 already exists locally from a previous process (likely a raw import)
        // We will just create HR_0020 here.

        // Mirror for HR_0020 (Training History)
        Schema::create('HR_0020', function (Blueprint $table) {
            $table->id('id'); // Local primary key
            $table->string('EmpNo')->index();
            $table->string('Title')->nullable();
            $table->date('TDate')->nullable();
            $table->string('TopicNo')->nullable();
            $table->string('Venue')->nullable();
            $table->string('Trainer')->nullable();
            $table->string('Category')->nullable(); // Internal/External
            $table->string('Status')->nullable();   // Competence/Evaluated/etc
            $table->string('SOPNo')->nullable();
            $table->timestamps();
        });

        // Mirror for HR_0027 (Training Participants)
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
        Schema::dropIfExists('HR_0020');
        Schema::dropIfExists('HR_0027');
    }
};
