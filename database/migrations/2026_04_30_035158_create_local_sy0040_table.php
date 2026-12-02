<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('SY_0040', function (Blueprint $table) {
            $table->string('MSYO')->index();
            $table->string('KEYCD1')->index();
            $table->string('KEYCD2')->nullable();
            $table->integer('MSEQ')->default(0);
            $table->integer('MMIN')->default(1);
            $table->integer('MMAX')->default(99999);
            $table->boolean('LOCK')->default(0);
            $table->string('LOCKBY')->nullable();
            $table->string('ABBRV')->nullable();
            $table->primary(['MSYO', 'KEYCD1']);
        });

        // Initialize with 2026 data based on user example (MSEQ=12)
        DB::table('SY_0040')->insert([
            'MSYO' => 'Training Session',
            'KEYCD1' => '26',
            'KEYCD2' => 'TRS',
            'MSEQ' => 12,
            'MMIN' => 1,
            'MMAX' => 99999
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('SY_0040');
    }
};
