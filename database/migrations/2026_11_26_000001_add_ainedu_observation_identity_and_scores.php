<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tms_job_observations', function (Blueprint $table) {
            $table->unsignedBigInteger('ainedu_observation_id')->nullable()->unique();
        });

        Schema::table('tms_job_observation_checklists', function (Blueprint $table) {
            $table->unsignedTinyInteger('portal_score')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tms_job_observation_checklists', function (Blueprint $table) {
            $table->dropColumn('portal_score');
        });

        Schema::table('tms_job_observations', function (Blueprint $table) {
            $table->dropUnique(['ainedu_observation_id']);
            $table->dropColumn('ainedu_observation_id');
        });
    }
};
