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
        // 1. Expand local sy_0100 mirror table
        Schema::table('sy_0100', function (Blueprint $table) {
            // Add missing columns if they don't exist
            if (!Schema::hasColumn('sy_0100', 'badgeno')) {
                $table->string('badgeno')->nullable()->after('EmpName');
            }
            if (!Schema::hasColumn('sy_0100', 'badgeno1')) {
                $table->string('badgeno1')->nullable()->after('badgeno');
            }
            if (!Schema::hasColumn('sy_0100', 'clocking')) {
                $table->boolean('clocking')->default(false)->after('badgeno1');
            }
            if (!Schema::hasColumn('sy_0100', 'titlecode')) {
                $table->string('titlecode')->nullable()->after('clocking');
            }
            if (!Schema::hasColumn('sy_0100', 'prefername')) {
                $table->string('prefername')->nullable()->after('titlecode');
            }
            if (!Schema::hasColumn('sy_0100', 'homeadd')) {
                $table->text('homeadd')->nullable()->after('prefername');
            }
            if (!Schema::hasColumn('sy_0100', 'homecode')) {
                $table->string('homecode')->nullable()->after('homeadd');
            }
            if (!Schema::hasColumn('sy_0100', 'seccode')) {
                $table->string('seccode')->nullable()->after('Post');
            }
            if (!Schema::hasColumn('sy_0100', 'subseccode')) {
                $table->string('subseccode')->nullable()->after('seccode');
            }
            if (!Schema::hasColumn('sy_0100', 'grpcode')) {
                $table->string('grpcode')->nullable()->after('subseccode');
            }
            if (!Schema::hasColumn('sy_0100', 'gradecode')) {
                $table->string('gradecode')->nullable()->after('grpcode');
            }
            if (!Schema::hasColumn('sy_0100', 'status')) {
                $table->string('status')->nullable()->after('gradecode');
            }
            if (!Schema::hasColumn('sy_0100', 'housephone')) {
                $table->string('housephone')->nullable()->after('status');
            }
            if (!Schema::hasColumn('sy_0100', 'handphone')) {
                $table->string('handphone')->nullable()->after('housephone');
            }
            if (!Schema::hasColumn('sy_0100', 'ethniccode')) {
                $table->string('ethniccode')->nullable()->after('handphone');
            }
            if (!Schema::hasColumn('sy_0100', 'gender')) {
                $table->string('gender')->nullable()->after('ethniccode');
            }
            if (!Schema::hasColumn('sy_0100', 'misccode1')) {
                $table->string('misccode1')->nullable()->after('gender');
            }
            if (!Schema::hasColumn('sy_0100', 'marital')) {
                $table->string('marital')->nullable()->after('misccode1');
            }
            if (!Schema::hasColumn('sy_0100', 'nationcode')) {
                $table->string('nationcode')->nullable()->after('marital');
            }
            if (!Schema::hasColumn('sy_0100', 'acadcode')) {
                $table->string('acadcode')->nullable()->after('nationcode');
            }
            if (!Schema::hasColumn('sy_0100', 'birthdate')) {
                $table->date('birthdate')->nullable()->after('acadcode');
            }
            if (!Schema::hasColumn('sy_0100', 'icnew')) {
                $table->string('icnew')->nullable()->after('birthdate');
            }
            if (!Schema::hasColumn('sy_0100', 'icold')) {
                $table->string('icold')->nullable()->after('icnew');
            }
            if (!Schema::hasColumn('sy_0100', 'epfno')) {
                $table->string('epfno')->nullable()->after('icold');
            }
            if (!Schema::hasColumn('sy_0100', 'socsono')) {
                $table->string('socsono')->nullable()->after('epfno');
            }
            if (!Schema::hasColumn('sy_0100', 'passport')) {
                $table->string('passport')->nullable()->after('socsono');
            }
            if (!Schema::hasColumn('sy_0100', 'passdate')) {
                $table->date('passdate')->nullable()->after('passport');
            }
            if (!Schema::hasColumn('sy_0100', 'wpermit')) {
                $table->string('wpermit')->nullable()->after('passdate');
            }
            if (!Schema::hasColumn('sy_0100', 'permitdate')) {
                $table->date('permitdate')->nullable()->after('wpermit');
            }
            if (!Schema::hasColumn('sy_0100', 'probation')) {
                $table->string('probation')->nullable()->after('permitdate');
            }
            if (!Schema::hasColumn('sy_0100', 'ConfirmStatus')) {
                $table->string('ConfirmStatus')->nullable()->after('probation');
            }
            if (!Schema::hasColumn('sy_0100', 'ConfirmDate')) {
                $table->date('ConfirmDate')->nullable()->after('ConfirmStatus');
            }
            if (!Schema::hasColumn('sy_0100', 'reason')) {
                $table->text('reason')->nullable()->after('ConfirmDate');
            }
            if (!Schema::hasColumn('sy_0100', 'Resign')) {
                $table->date('Resign')->nullable()->after('reason');
            }
            if (!Schema::hasColumn('sy_0100', 'retire')) {
                $table->date('retire')->nullable()->after('Resign');
            }
            if (!Schema::hasColumn('sy_0100', 'retiredate')) {
                $table->date('retiredate')->nullable()->after('retire');
            }
            if (!Schema::hasColumn('sy_0100', 'retireage')) {
                $table->string('retireage')->nullable()->after('retiredate');
            }
            if (!Schema::hasColumn('sy_0100', 'branchcode')) {
                $table->string('branchcode')->nullable()->after('retireage');
            }
            if (!Schema::hasColumn('sy_0100', 'contname')) {
                $table->string('contname')->nullable()->after('branchcode');
            }
            if (!Schema::hasColumn('sy_0100', 'contrelate')) {
                $table->string('contrelate')->nullable()->after('contname');
            }
            if (!Schema::hasColumn('sy_0100', 'conthouse')) {
                $table->string('conthouse')->nullable()->after('contrelate');
            }
            if (!Schema::hasColumn('sy_0100', 'contoffice')) {
                $table->string('contoffice')->nullable()->after('conthouse');
            }
            if (!Schema::hasColumn('sy_0100', 'conthphone')) {
                $table->string('conthphone')->nullable()->after('contoffice');
            }
            if (!Schema::hasColumn('sy_0100', 'AReader')) {
                $table->string('AReader')->nullable()->after('conthphone');
            }
            if (!Schema::hasColumn('sy_0100', 'AReader2')) {
                $table->string('AReader2')->nullable()->after('AReader');
            }
            if (!Schema::hasColumn('sy_0100', 'AReader3')) {
                $table->string('AReader3')->nullable()->after('AReader2');
            }
            if (!Schema::hasColumn('sy_0100', 'Grade')) {
                $table->string('Grade')->nullable()->after('AReader3');
            }
            if (!Schema::hasColumn('sy_0100', 'Parade')) {
                $table->string('Parade')->nullable()->after('Grade');
            }
            if (!Schema::hasColumn('sy_0100', 'ParadeEffectiveDt')) {
                $table->date('ParadeEffectiveDt')->nullable()->after('Parade');
            }
            if (!Schema::hasColumn('sy_0100', 'ResignStatus')) {
                $table->string('ResignStatus')->nullable()->after('ParadeEffectiveDt');
            }
            if (!Schema::hasColumn('sy_0100', 'MedicalCheckUp')) {
                $table->string('MedicalCheckUp')->nullable()->after('ResignStatus');
            }
            if (!Schema::hasColumn('sy_0100', 'MedicalDate')) {
                $table->date('MedicalDate')->nullable()->after('MedicalCheckUp');
            }
            if (!Schema::hasColumn('sy_0100', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 2. Expand local employees table
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'deleted_at')) {
                $table->softDeletes();
            }
            if (!Schema::hasColumn('employees', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('email');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sy_0100', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
