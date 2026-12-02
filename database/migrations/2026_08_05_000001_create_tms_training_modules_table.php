<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TMS — training_modules
     * Defines the canonical module catalogue: category + sub-type taxonomy.
     * Links to legacy HR_0026 via tms_training_sessions.legacy_trs.
     */
    public function up(): void
    {
        if (Schema::hasTable('tms_training_modules')) {
            return;
        }

        Schema::create('tms_training_modules', function (Blueprint $table) {
            $table->id();

            $table->string('code', 30)->unique()->comment('Unique module code, e.g. GMP-001, OJT-FILL-01');
            $table->string('title', 200);
            $table->text('description')->nullable();

            $table->enum('category', ['INTERNAL', 'EXTERNAL'])->index();
            $table->enum('sub_type', [
                'OJT_QUIZ',
                'OJT_OBSERVATION',
                'COMPULSORY_GMP',
                'EXTERNAL_THIRD_PARTY',
                'EXTERNAL_GENERAL',
            ])->index();

            $table->decimal('passing_score', 5, 2)->default(80.00)
                ->comment('Minimum passing percentage');
            $table->unsignedTinyInteger('max_resits')->default(2)
                ->comment('Max allowed re-sits before mandatory retraining');
            $table->unsignedTinyInteger('resit_window_days')->default(5)
                ->comment('Days window to complete re-sits');
            $table->boolean('tee_required')->default(false)
                ->comment('True for EXTERNAL_THIRD_PARTY — triggers 60-day TEE');
            $table->unsignedSmallInteger('tee_due_days')->default(60)
                ->comment('Days after completion to create TEE');
            $table->string('external_provider_name', 150)->nullable()
                ->comment('Free-text provider name for external sessions');

            $table->boolean('is_active')->default(true);
            $table->string('created_by', 30)->nullable()->comment('EmpNo of creator');
            $table->string('updated_by', 30)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tms_training_modules');
    }
};
