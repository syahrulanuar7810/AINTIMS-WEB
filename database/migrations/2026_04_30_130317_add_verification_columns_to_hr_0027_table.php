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
        Schema::table('hr_0027', function (Blueprint $table) {
            $table->boolean('attended')->default(true)->after('Status');
            $table->boolean('handout_complete')->default(false)->after('attended');
            $table->timestamp('verified_at')->nullable()->after('handout_complete');
            $table->string('verified_by')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('hr_0027', function (Blueprint $table) {
            $table->dropColumn(['attended', 'handout_complete', 'verified_at', 'verified_by']);
        });
    }
};
