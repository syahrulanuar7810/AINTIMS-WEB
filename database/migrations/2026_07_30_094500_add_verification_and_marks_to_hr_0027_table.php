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
        Schema::table('HR_0027', function (Blueprint $table) {
            if (!Schema::hasColumn('HR_0027', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('Status');
            }
            if (!Schema::hasColumn('HR_0027', 'verification_status')) {
                $table->string('verification_status')->default('PENDING')->after('is_verified');
            }
            if (!Schema::hasColumn('HR_0027', 'quiz_score')) {
                $table->string('quiz_score')->nullable()->after('verification_status');
            }
            if (!Schema::hasColumn('HR_0027', 'trainer_rating')) {
                $table->string('trainer_rating')->nullable()->after('quiz_score');
            }
            if (!Schema::hasColumn('HR_0027', 'training_rating')) {
                $table->string('training_rating')->nullable()->after('trainer_rating');
            }
            if (!Schema::hasColumn('HR_0027', 'verification_remarks')) {
                $table->text('verification_remarks')->nullable()->after('training_rating');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('HR_0027', function (Blueprint $table) {
            $table->dropColumn([
                'is_verified',
                'verification_status',
                'quiz_score',
                'trainer_rating',
                'training_rating',
                'verification_remarks'
            ]);
        });
    }
};
