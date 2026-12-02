<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_attendance_clock_events', function (Blueprint $table) {
            $table->unsignedBigInteger('portal_checkin_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('training_attendance_clock_events', function (Blueprint $table) {
            $table->dropUnique(['portal_checkin_id']);
            $table->dropColumn('portal_checkin_id');
        });
    }
};
