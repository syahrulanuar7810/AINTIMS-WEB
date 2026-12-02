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
        if (!Schema::hasTable('quizzes')) {
            Schema::create('quizzes', function (Blueprint $table) {
                $table->id();
                $table->string('trs')->index();
                $table->string('topic_no')->nullable()->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->integer('passing_score')->default(70); // Percentage
                $table->integer('time_limit_minutes')->default(0); // 0 = unlimited
                $table->boolean('is_active')->default(true);
                $table->boolean('allow_retake')->default(false);
                $table->string('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('quiz_questions')) {
            Schema::create('quiz_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quiz_id')->constrained('quizzes')->onDelete('cascade');
                $table->text('question_text');
                $table->string('question_type')->default('MCQ'); // MCQ, TRUE_FALSE
                $table->json('options')->nullable(); // ["Option A", "Option B", ...]
                $table->string('correct_answer'); // e.g. "0", "1", or option text
                $table->integer('points')->default(1);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('quiz_attempts')) {
            Schema::create('quiz_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quiz_id')->constrained('quizzes')->onDelete('cascade');
                $table->string('trs')->index();
                $table->string('emp_no')->index();
                $table->float('score')->default(0);
                $table->float('total_points')->default(0);
                $table->float('percentage')->default(0);
                $table->string('status')->default('FAILED'); // PASSED, FAILED
                $table->json('answers_json')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
    }
};
