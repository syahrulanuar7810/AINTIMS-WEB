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
        Schema::table('TE_AUDIT_TRAIL', function (Blueprint $table) {
            $table->longText('OLD_VALUES')->nullable()->after('DESCRIPTION');
            $table->longText('NEW_VALUES')->nullable()->after('OLD_VALUES');
            $table->string('SIGNATURE_PURPOSE')->nullable()->after('NEW_VALUES');
            $table->timestamp('ESIGN_DATE')->nullable()->after('SIGNATURE_PURPOSE');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('TE_AUDIT_TRAIL', function (Blueprint $table) {
            $table->dropColumn(['OLD_VALUES', 'NEW_VALUES', 'SIGNATURE_PURPOSE', 'ESIGN_DATE']);
        });
    }
};
