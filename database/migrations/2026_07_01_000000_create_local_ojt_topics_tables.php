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
        Schema::create('IN_0150', function (Blueprint $table) {
            $table->string('TopicNo', 20)->primary();
            $table->string('Topic', 255)->nullable();
            $table->string('Category', 50)->nullable();
            $table->string('Trainer', 50)->nullable();
            $table->string('Provider', 50)->nullable();
            $table->string('Division', 50)->nullable();
            $table->string('Dept', 50)->nullable();
            $table->string('Sect', 50)->nullable();
            $table->string('Sect_Disp', 50)->nullable();
            $table->string('Sect_Fill', 50)->nullable();
            $table->string('Sect_AClave', 50)->nullable();
            $table->string('Sect_Pack', 50)->nullable();
            $table->char('F_New', 1)->nullable();
            $table->char('F_Year', 1)->nullable();
            $table->char('F_WR', 1)->nullable();
            $table->char('F_Oth', 1)->nullable();
            $table->string('F_ONote', 255)->nullable();
            $table->char('Eva_NR', 1)->nullable();
            $table->char('Eva_Practical', 1)->nullable();
            $table->char('Eva_Paper', 1)->nullable();
            $table->char('Eva_OJob', 1)->nullable();
            $table->char('Grade1', 1)->nullable();
            $table->char('Grade2', 1)->nullable();
            $table->char('Grade3', 1)->nullable();
            $table->char('Grade4', 1)->nullable();
            $table->char('Grade5', 1)->nullable();
            $table->char('Grade6', 1)->nullable();
            $table->char('Grade7', 1)->nullable();
            $table->char('Grade8', 1)->nullable();
            $table->char('Grade9', 1)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('IN_0150A', function (Blueprint $table) {
            $table->string('TopicNo', 20)->primary();
            $table->string('Topic', 255)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('IN_0150B', function (Blueprint $table) {
            $table->id('id');
            $table->string('TopicNo', 20)->index();
            $table->string('DivCode', 20)->nullable();
            $table->string('DeptCode', 20)->nullable();
            $table->string('SectCode', 20)->nullable();
            $table->string('SubSectCode', 20)->nullable();
            $table->string('UnitCode', 20)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('IN_0150C', function (Blueprint $table) {
            $table->id('id');
            $table->string('TopicNo', 20)->index();
            $table->string('Frequency', 50)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('IN_0150D', function (Blueprint $table) {
            $table->id('id');
            $table->string('TopicNo', 20)->index();
            $table->string('Evaluation', 100)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('IN_0150E', function (Blueprint $table) {
            $table->id('id');
            $table->string('TopicNo', 20)->index();
            $table->string('Grade', 20)->nullable();
            $table->string('DivCode', 20)->nullable();
            $table->string('DeptCode', 20)->nullable();
            $table->string('SectCode', 20)->nullable();
            $table->string('SubSectCode', 20)->nullable();
            $table->string('UnitCode', 20)->nullable();
            $table->char('G1', 1)->nullable();
            $table->char('G2', 1)->nullable();
            $table->char('G3', 1)->nullable();
            $table->char('G4', 1)->nullable();
            $table->char('G5', 1)->nullable();
            $table->char('G6', 1)->nullable();
            $table->char('G7', 1)->nullable();
            $table->char('G8', 1)->nullable();
            $table->char('G9', 1)->nullable();
            $table->char('G10', 1)->nullable();
            $table->char('G11', 1)->nullable();
            $table->char('G12', 1)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('IN_0150F', function (Blueprint $table) {
            $table->id('id');
            $table->string('TopicNo', 20)->index();
            $table->string('SOPNo', 50)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('IN_0150G', function (Blueprint $table) {
            $table->id('id');
            $table->string('TopicNo', 20)->index();
            $table->string('Trainer', 20)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->datetime('AddDate')->nullable();
            $table->datetime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->datetime('EditDate')->nullable();
            $table->datetime('EditTime')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('IN_0150G');
        Schema::dropIfExists('IN_0150F');
        Schema::dropIfExists('IN_0150E');
        Schema::dropIfExists('IN_0150D');
        Schema::dropIfExists('IN_0150C');
        Schema::dropIfExists('IN_0150B');
        Schema::dropIfExists('IN_0150A');
        Schema::dropIfExists('IN_0150');
    }
};
