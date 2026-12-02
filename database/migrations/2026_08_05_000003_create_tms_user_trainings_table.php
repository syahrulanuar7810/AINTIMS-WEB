<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TMS — tms_user_trainings
     * Per-person enrollment record. Mirrors legacy HR_0027.
     * Composite index (session_id + emp_no) enforces one enrollment per person per session.
     */
    public function up(): void
    {
        if (Schema::hasTable('tms_user_trainings')) {
            return;
        }

        Schema::create('tms_user_trainings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('session_id')
                ->constrained('tms_training_sessions')
                ->onDelete('cascade');

            $table->string('emp_no', 30)->index()
                ->comment('EmpNo — resolves to SY_0100 / SY_0050');

            // Legacy link
            $table->string('legacy_trs', 30)->nullable()->index()
                ->comment('HR_0027.TRS for backward sync');

            $table->enum('attendance_status', ['PENDING', 'ATTENDED', 'ABSENT'])
                ->default('PENDING');

            $table->enum('overall_status', [
                'IN_PROGRESS',
                'PASSED',
                'FAILED',
                'RE_SIT_REQUIRED',
                'INCOMPLETE',
            ])->default('IN_PROGRESS')->index();

            // Scores
            $table->decimal('quiz_score', 5, 2)->nullable();
            $table->string('quiz_status', 20)->nullable()->comment('PASSED | FAILED');
            $table->text('quiz_remarks')->nullable();
            $table->decimal('ojt_score', 5, 2)->nullable();
            $table->string('ojt_status', 20)->nullable()->comment('COMPETENT | NOT_YET_COMPETENT');
            $table->text('ojt_remarks')->nullable();

            // Re-sit tracking
            $table->unsignedTinyInteger('resit_count')->default(0);
            $table->date('resit_deadline')->nullable();

            // External training
            $table->string('certificate_url', 500)->nullable()
                ->comment('Storage path to uploaded certificate file');
            $table->string('certificate_original_name', 255)->nullable();
            $table->dateTime('certificate_uploaded_at')->nullable();

            // Ratings
            $table->unsignedTinyInteger('trainer_rating')->nullable()->comment('1-5 star rating of trainer');
            $table->unsignedTinyInteger('training_rating')->nullable()->comment('1-5 star rating of training');
            $table->text('verification_remarks')->nullable();
            $table->string('verification_status', 30)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->string('verified_by', 30)->nullable();
            $table->dateTime('verified_at')->nullable();

            $table->dateTime('completion_date')->nullable();
            $table->string('registered_by', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Enforce one enrollment per person per session
            $table->unique(['session_id', 'emp_no'], 'uq_session_emp');
            $table->index(['emp_no', 'overall_status'], 'idx_emp_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tms_user_trainings');
    }
};
