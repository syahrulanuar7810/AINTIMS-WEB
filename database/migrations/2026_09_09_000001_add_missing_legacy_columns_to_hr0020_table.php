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
        if (Schema::hasTable('HR_0020')) {
            Schema::table('HR_0020', function (Blueprint $table) {
                if (!Schema::hasColumn('HR_0020', 'NOD')) {
                    $table->decimal('NOD', 8, 2)->nullable()->default(1.0)->after('TopicNo');
                }
                if (!Schema::hasColumn('HR_0020', 'Cost')) {
                    $table->decimal('Cost', 12, 2)->nullable()->default(0.00)->after('NOD');
                }
                if (!Schema::hasColumn('HR_0020', 'Period')) {
                    $table->integer('Period')->nullable()->default(6)->after('Trainer');
                }
                if (!Schema::hasColumn('HR_0020', 'AddUser')) {
                    $table->string('AddUser', 100)->nullable()->after('SOPNo');
                }
                if (!Schema::hasColumn('HR_0020', 'AddDate')) {
                    $table->string('AddDate', 30)->nullable()->after('AddUser');
                }
                if (!Schema::hasColumn('HR_0020', 'AddTime')) {
                    $table->string('AddTime', 30)->nullable()->after('AddDate');
                }
                if (!Schema::hasColumn('HR_0020', 'EditUser')) {
                    $table->string('EditUser', 100)->nullable()->after('AddTime');
                }
                if (!Schema::hasColumn('HR_0020', 'EditDate')) {
                    $table->string('EditDate', 30)->nullable()->after('EditUser');
                }
                if (!Schema::hasColumn('HR_0020', 'EditTime')) {
                    $table->string('EditTime', 30)->nullable()->after('EditDate');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('HR_0020')) {
            Schema::table('HR_0020', function (Blueprint $table) {
                $cols = ['NOD', 'Cost', 'Period', 'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('HR_0020', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
