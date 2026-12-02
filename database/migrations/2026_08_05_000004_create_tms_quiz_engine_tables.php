<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TMS — Quiz Engine (TMS-native tables)
     * tms_quizzes: one quiz per training session
     * tms_quiz_questions: MCQ, TRUE_FALSE, SHORT_ANSWER
     * tms_quiz_options: answer choices for MCQ/TRUE_FALSE
     * tms_quiz_attempts: one attempt record per person per session (with re-sit support)
     * tms_quiz_responses: per-question answer & marks
     *
     * These EXTEND (not replace) the existing quizzes / quiz_questions / quiz_attempts tables.
     * The sync observer keeps the legacy tables in sync for the public quiz UI.
     */
    public function up(): void
    {
        // ── tms_quizzes ─────────────────────────────────────────────────────
        if (!Schema::hasTable('tms_quizzes')) {
            Schema::create('tms_quizzes', function (Blueprint $table) {
                $table->id();

                $table->foreignId('session_id')
                    ->constrained('tms_training_sessions')
                    ->onDelete('cascade');

                // Link to legacy quiz for sync
                $table->unsignedBigInteger('legacy_quiz_id')->nullable()->index()
                    ->comment('quizzes.id — kept in sync for public quiz UI');

                $table->string('title', 150);
                $table->text('description')->nullable();
                $table->decimal('passing_score', 5, 2)->default(70.00)
                    ->comment('Percentage required to pass');
                $table->unsignedSmallInteger('time_limit_minutes')->default(0)
                    ->comment('0 = no time limit');
                $table->boolean('allow_retake')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('total_marks')->default(0)
                    ->comment('Auto-calculated from question points');

                $table->string('created_by', 30)->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->unique('session_id'); // One quiz per session
            });
        }

        // ── tms_quiz_questions ───────────────────────────────────────────────
        if (!Schema::hasTable('tms_quiz_questions')) {
            Schema::create('tms_quiz_questions', function (Blueprint $table) {
                $table->id();

                $table->foreignId('quiz_id')
                    ->constrained('tms_quizzes')
                    ->onDelete('cascade');

                $table->text('question_text');
                $table->enum('question_type', [
                    'MCQ',          // Single-answer multiple choice
                    'MCQ_MULTI',    // Multi-answer multiple choice
                    'TRUE_FALSE',
                    'SHORT_ANSWER', // Manual grading by trainer
                ])->default('MCQ');

                $table->unsignedSmallInteger('points')->default(10);
                $table->unsignedSmallInteger('sort_order')->default(0);

                // For MCQ: store correct answer index/indices as JSON
                // For SHORT_ANSWER: store model answer for trainer reference
                $table->json('correct_answer')->nullable()
                    ->comment('Array of correct option indices, or model answer string');

                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['quiz_id', 'sort_order']);
            });
        }

        // ── tms_quiz_options ─────────────────────────────────────────────────
        if (!Schema::hasTable('tms_quiz_options')) {
            Schema::create('tms_quiz_options', function (Blueprint $table) {
                $table->id();

                $table->foreignId('question_id')
                    ->constrained('tms_quiz_questions')
                    ->onDelete('cascade');

                $table->text('option_text');
                $table->boolean('is_correct')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['question_id', 'sort_order']);
            });
        }

        // ── tms_quiz_attempts ────────────────────────────────────────────────
        if (!Schema::hasTable('tms_quiz_attempts')) {
            Schema::create('tms_quiz_attempts', function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_training_id')
                    ->constrained('tms_user_trainings')
                    ->onDelete('cascade');

                $table->foreignId('quiz_id')
                    ->constrained('tms_quizzes')
                    ->onDelete('cascade');

                // Link to legacy attempt for sync
                $table->unsignedBigInteger('legacy_attempt_id')->nullable()->index()
                    ->comment('quiz_attempts.id — kept in sync');

                $table->unsignedTinyInteger('attempt_number')->default(1);
                $table->decimal('score_obtained', 5, 2)->nullable();
                $table->decimal('total_marks', 5, 2)->nullable();
                $table->decimal('percentage', 5, 2)->nullable();

                $table->enum('status', ['IN_PROGRESS', 'SUBMITTED', 'PASSED', 'FAILED'])
                    ->default('IN_PROGRESS');
                $table->boolean('is_passed')->nullable();
                $table->boolean('is_finalized')->default(false)
                    ->comment('True once trainer has graded all short answers');

                // Trainer grading fields
                $table->string('marked_by_emp_no', 30)->nullable();
                $table->dateTime('marked_at')->nullable();
                $table->text('trainer_remarks')->nullable();

                $table->dateTime('started_at')->nullable();
                $table->dateTime('submitted_at')->nullable();
                $table->timestamps();

                $table->index(['user_training_id', 'attempt_number']);
                $table->index(['quiz_id', 'status']);
            });
        }

        // ── tms_quiz_responses ───────────────────────────────────────────────
        if (!Schema::hasTable('tms_quiz_responses')) {
            Schema::create('tms_quiz_responses', function (Blueprint $table) {
                $table->id();

                $table->foreignId('attempt_id')
                    ->constrained('tms_quiz_attempts')
                    ->onDelete('cascade');

                $table->foreignId('question_id')
                    ->constrained('tms_quiz_questions')
                    ->onDelete('cascade');

                // For MCQ: selected option id(s) as JSON
                $table->json('selected_option_ids')->nullable();
                // For SHORT_ANSWER: free text response
                $table->text('text_response')->nullable();

                $table->decimal('marks_awarded', 5, 2)->default(0.00);
                $table->boolean('is_correct')->nullable()
                    ->comment('NULL = pending manual grading for SHORT_ANSWER');
                $table->text('grader_note')->nullable();
                $table->timestamps();

                $table->unique(['attempt_id', 'question_id'], 'uq_attempt_question');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tms_quiz_responses');
        Schema::dropIfExists('tms_quiz_attempts');
        Schema::dropIfExists('tms_quiz_options');
        Schema::dropIfExists('tms_quiz_questions');
        Schema::dropIfExists('tms_quizzes');
    }
};
