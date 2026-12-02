<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add TnD Training Taxonomy columns to local HR_0026 table.
     */
    public function up(): void
    {
        if (Schema::hasTable('HR_0026')) {
            Schema::table('HR_0026', function (Blueprint $table) {
                if (!Schema::hasColumn('HR_0026', 'training_type')) {
                    $table->string('training_type', 50)->nullable()->after('TRS')->index();
                }
                if (!Schema::hasColumn('HR_0026', 'training_category')) {
                    $table->string('training_category', 20)->nullable()->after('training_type')->index();
                }
                if (!Schema::hasColumn('HR_0026', 'delivery_mode')) {
                    $table->string('delivery_mode', 50)->nullable()->after('training_category');
                }
                if (!Schema::hasColumn('HR_0026', 'required_form_code')) {
                    $table->string('required_form_code', 30)->nullable()->after('delivery_mode');
                }
            });

            // Backfill existing local sessions based on legacy data heuristics
            DB::table('HR_0026')->whereNull('training_type')->chunkById(200, function ($sessions) {
                foreach ($sessions as $s) {
                    $ojtNo = trim((string)($s->OJTNo ?? ''));
                    $trainerType = strtoupper(trim((string)($s->TrainerType ?? '')));
                    $teeStatus = strtoupper(trim((string)($s->TEE_Status ?? '')));

                    $type = 'OJT';
                    $category = 'INTERNAL';
                    $delivery = 'WORKPLACE';
                    $form = ((int)($s->Target ?? 1)) === 1 ? 'F-Y-016' : 'F-Y-002';

                    if (!empty($ojtNo)) {
                        $type = 'OJT';
                        $category = 'INTERNAL';
                        $delivery = 'WORKPLACE';
                    } elseif ($trainerType === 'EXI') {
                        $type = 'INHOUSE_EXT';
                        $category = 'EXTERNAL';
                        $delivery = 'CLASSROOM';
                        $form = 'F-Y-029';
                    } elseif ($trainerType === 'EX' || $trainerType === 'EXTERNAL') {
                        $type = 'PUBLIC';
                        $category = 'EXTERNAL';
                        $delivery = 'EXTERNAL_VENUE';
                        $form = 'F-Y-029';
                    } elseif ($teeStatus === 'YES') {
                        $type = 'GENERAL_F2F';
                        $category = 'INTERNAL';
                        $delivery = 'CLASSROOM';
                        $form = 'F-Y-002';
                    }

                    DB::table('HR_0026')->where('TRS', $s->TRS)->update([
                        'training_type'      => $type,
                        'training_category'  => $category,
                        'delivery_mode'      => $delivery,
                        'required_form_code' => $form,
                    ]);
                }
            }, 'TRS');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('HR_0026')) {
            Schema::table('HR_0026', function (Blueprint $table) {
                $columns = ['training_type', 'training_category', 'delivery_mode', 'required_form_code'];
                foreach ($columns as $col) {
                    if (Schema::hasColumn('HR_0026', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

