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
        // 1. Training Topics Master Directory (The "What")
        if (!Schema::hasTable('training_topics')) {
            Schema::create('training_topics', function (Blueprint $table) {
                $table->id();
                $table->string('topic_no', 50)->unique();
                $table->string('title', 255)->index();
                $table->string('category', 100)->nullable();
                $table->string('sop_no', 100)->nullable()->index();
                $table->string('frequency', 50)->default('ANNUAL'); // LIFETIME, 6_MONTHS, ANNUAL, 2_YEARS, 3_YEARS
                $table->integer('frequency_months')->default(12);
                $table->string('evaluation_method', 50)->default('OBSERVATION'); // OBSERVATION, QUIZ, BOTH
                $table->integer('passing_score')->default(70);
                $table->integer('time_limit_minutes')->default(15);
                $table->boolean('is_active')->default(true)->index();
                $table->string('created_by', 50)->nullable();
                $table->string('updated_by', 50)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 2. OJT Programs Matrix Master (The "Who")
        if (!Schema::hasTable('ojt_programs')) {
            Schema::create('ojt_programs', function (Blueprint $table) {
                $table->id();
                $table->string('ojt_code', 50)->unique();
                $table->string('title', 255)->nullable();
                $table->string('division_code', 20)->nullable();
                $table->string('dept_code', 20)->nullable()->index();
                $table->string('section_code', 20)->nullable();
                $table->string('subsect_code', 20)->nullable();
                $table->string('unit_code', 20)->nullable();
                $table->string('position', 100)->nullable()->index();
                $table->string('min_grade', 20)->nullable();
                $table->string('max_grade', 20)->nullable();
                $table->date('effective_date')->nullable();
                $table->string('status', 20)->default('ACTIVE');
                $table->string('created_by', 50)->nullable();
                $table->string('updated_by', 50)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 3. OJT Curriculum Map Junction Table (Program to Topic Association)
        if (!Schema::hasTable('ojt_curriculum')) {
            Schema::create('ojt_curriculum', function (Blueprint $table) {
                $table->id();
                $table->string('ojt_code', 50)->index();
                $table->string('topic_no', 50)->index();
                $table->integer('sequence_order')->default(1);
                $table->boolean('is_mandatory')->default(true);
                $table->string('frequency_override', 50)->nullable();
                $table->integer('frequency_months_override')->nullable();
                $table->timestamps();

                $table->unique(['ojt_code', 'topic_no'], 'uniq_ojt_topic');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ojt_curriculum');
        Schema::dropIfExists('ojt_programs');
        Schema::dropIfExists('training_topics');
    }
};
