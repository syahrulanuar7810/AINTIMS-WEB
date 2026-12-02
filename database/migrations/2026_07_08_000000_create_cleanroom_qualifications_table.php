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
        Schema::create('cleanroom_qualifications', function (Blueprint $table) {
            $table->id();
            $table->string('emp_no', 30)->index();
            $table->string('qualify_type', 20)->default('QUALIFY'); // QUALIFY, RE-QUALIFY
            $table->string('grade', 10); // A/B, C/D
            $table->string('status', 20)->default('ACTIVE'); // ACTIVE, EXPIRED
            $table->date('qualification_date');
            $table->date('expiry_date');
            $table->json('checklist_data')->nullable(); // Stores the checklist items results, dates, remarks
            $table->string('prepared_by', 30)->nullable();
            $table->string('checked_by', 30)->nullable();
            $table->string('approved_by', 30)->nullable();
            $table->string('verified_by_microbiologist', 30)->nullable();
            $table->string('acknowledged_by_hr', 30)->nullable();
            $table->string('esign_purpose', 255)->nullable();
            $table->timestamps();
            $table->softDeletes(); // GAMP 5 Compliance
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cleanroom_qualifications');
    }
};
