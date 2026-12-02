<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TMS — Job Observation Workflow
     * tms_job_observations: supervisor evaluation header
     * tms_job_observation_checklists: individual rubric items
     */
    public function up(): void
    {
        // ── tms_job_observations ─────────────────────────────────────────────
        if (!Schema::hasTable('tms_job_observations')) {
            Schema::create('tms_job_observations', function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_training_id')
                    ->constrained('tms_user_trainings')
                    ->onDelete('cascade');

                $table->string('supervisor_emp_no', 30)->index()
                    ->comment('EmpNo of evaluating supervisor');
                $table->string('supervisor_name', 100)->nullable()
                    ->comment('Denormalized for offline/display use');

                $table->unsignedTinyInteger('observation_number')->default(1)
                    ->comment('1 = initial, 2 = re-observe, etc.');

                $table->dateTime('evaluation_date');
                $table->string('evaluation_location', 150)->nullable()
                    ->comment('Floor/area where observation was conducted');

                $table->enum('overall_result', [
                    'COMPETENT',
                    'NOT_YET_COMPETENT',
                    'PENDING',
                ])->default('PENDING');

                $table->unsignedTinyInteger('total_tasks')->default(0);
                $table->unsignedTinyInteger('compliant_tasks')->default(0);
                $table->decimal('compliance_rate', 5, 2)->nullable()
                    ->comment('Percentage: compliant_tasks / total_tasks * 100');

                $table->date('resit_date')->nullable()
                    ->comment('Date set for re-observation if NOT_YET_COMPETENT');
                $table->text('supervisor_notes')->nullable();

                $table->string('signed_by_supervisor', 30)->nullable();
                $table->dateTime('signed_at')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_training_id', 'observation_number']);
                $table->index(['supervisor_emp_no', 'overall_result']);
            });
        }

        // ── tms_job_observation_checklists ───────────────────────────────────
        if (!Schema::hasTable('tms_job_observation_checklists')) {
            Schema::create('tms_job_observation_checklists', function (Blueprint $table) {
                $table->id();

                $table->foreignId('observation_id')
                    ->constrained('tms_job_observations')
                    ->onDelete('cascade');

                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->string('task_description', 500);
                $table->string('criteria', 500)->nullable()
                    ->comment('What "compliant" looks like for this task');

                $table->enum('result', [
                    'COMPLIANT',
                    'NON_COMPLIANT',
                    'NOT_OBSERVED',
                ])->default('NOT_OBSERVED');

                $table->boolean('is_compliant')->default(false)
                    ->comment('Convenience boolean: true = COMPLIANT');
                $table->string('remarks', 500)->nullable();

                $table->timestamps();

                $table->index(['observation_id', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tms_job_observation_checklists');
        Schema::dropIfExists('tms_job_observations');
    }
};
