<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TMS — tms_training_sessions
     * Canonical session record. Mirrors legacy HR_0026 via legacy_trs.
     * The sync observer keeps HR_0026 in sync for backward compatibility.
     */
    public function up(): void
    {
        if (Schema::hasTable('tms_training_sessions')) {
            return;
        }

        Schema::create('tms_training_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('module_id')
                ->constrained('tms_training_modules')
                ->onDelete('restrict')
                ->comment('FK → tms_training_modules');

            // Link back to legacy system
            $table->string('legacy_trs', 30)->nullable()->unique()
                ->comment('HR_0026.TRS — keeps legacy system in sync');

            $table->string('trainer_emp_no', 30)->nullable()
                ->comment('EmpNo of internal trainer (SY_0100)');
            $table->string('trainer_type', 20)->nullable()
                ->comment('INTERNAL | EXTERNAL');
            $table->string('external_provider_name', 150)->nullable();

            $table->string('location', 150)->nullable();
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->unsignedSmallInteger('target_pax')->default(0);
            $table->unsignedSmallInteger('registered_pax')->default(0);
            $table->unsignedSmallInteger('actual_pax')->default(0);

            $table->enum('status', [
                'PLANNED',
                'IN_PROGRESS',
                'COMPLETED',
                'CANCELLED',
                'POSTPONED',
            ])->default('PLANNED')->index();

            $table->decimal('trainer_fee', 10, 2)->nullable();
            $table->string('budget_category', 50)->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->date('postponed_date')->nullable();

            $table->string('created_by', 30)->nullable();
            $table->string('updated_by', 30)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'start_date']);
            $table->index('module_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tms_training_sessions');
    }
};
