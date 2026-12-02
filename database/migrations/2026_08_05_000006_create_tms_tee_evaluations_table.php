<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TMS — Training Effectiveness Evaluations
     * Extends (does not replace) the existing te_0001 table.
     * Auto-created by TriggerTeeEvaluation command 60 days after EXTERNAL_THIRD_PARTY completion.
     * Linked back to te_0001 via legacy_teid for backward-compat backups.
     */
    public function up(): void
    {
        if (Schema::hasTable('tms_tee_evaluations')) {
            return;
        }

        Schema::create('tms_tee_evaluations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_training_id')
                ->constrained('tms_user_trainings')
                ->onDelete('cascade');

            // Link to legacy te_0001 for backward-compat sync
            $table->unsignedBigInteger('legacy_teid')->nullable()->index()
                ->comment('te_0001.teid — kept in sync');

            $table->string('supervisor_emp_no', 30)->index()
                ->comment('EmpNo of evaluating supervisor');
            $table->string('supervisor_name', 100)->nullable();
            $table->string('supervisor_email', 150)->nullable();

            $table->date('due_date')->index();
            $table->dateTime('reminder_sent_at')->nullable();
            $table->unsignedTinyInteger('reminders_sent')->default(0);

            $table->enum('status', [
                'PENDING',
                'COMPLETED',
                'OVERDUE',
            ])->default('PENDING')->index();

            // Evaluation ratings (1–5 scale)
            $table->unsignedTinyInteger('kpi_impact_rating')->nullable()
                ->comment('1=Poor … 5=Excellent — KPI impact from training');
            $table->unsignedTinyInteger('skill_application_rating')->nullable()
                ->comment('1=Poor … 5=Excellent — on-the-job skill application');
            $table->unsignedTinyInteger('knowledge_retention_rating')->nullable()
                ->comment('1=Poor … 5=Excellent — knowledge retained');
            $table->unsignedTinyInteger('attitude_rating')->nullable()
                ->comment('1=Poor … 5=Excellent — attitude/behaviour change');
            $table->unsignedTinyInteger('overall_effectiveness_rating')->nullable()
                ->comment('1=Poor … 5=Excellent — overall training effectiveness');

            $table->decimal('total_score', 5, 2)->nullable()
                ->comment('Auto-calculated average of all ratings');
            $table->string('result', 20)->nullable()
                ->comment('EFFECTIVE | PARTIALLY_EFFECTIVE | NOT_EFFECTIVE');

            $table->text('supervisor_comments')->nullable();
            $table->text('recommended_followup')->nullable();

            $table->dateTime('evaluated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'due_date'], 'idx_tee_status_due');
            $table->unique('user_training_id', 'uq_tee_user_training');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tms_tee_evaluations');
    }
};
