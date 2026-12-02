<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_attendance_clock_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('trs', 64);
            $table->string('participant_trs', 64);
            $table->string('emp_no', 64);
            $table->string('direction', 3);
            $table->dateTime('scanned_at');
            $table->uuid('request_id')->unique();
            $table->boolean('legacy_sync_pending')->default(false);
            $table->index(['trs', 'emp_no', 'id']);
            $table->index(['legacy_sync_pending', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_attendance_clock_events');
    }
};
