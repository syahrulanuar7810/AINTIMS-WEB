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
        Schema::create('IN_0150H', function (Blueprint $table) {
            $table->id('id'); // Local auto-increment ID
            $table->string('TopicNo', 20)->index();
            $table->string('DivCode', 20)->default('-');
            $table->string('DeptCode', 20)->default('-');
            $table->string('SectCode', 20)->default('-');
            $table->string('SubSectCode', 20)->default('-');
            $table->string('UnitCode', 20)->default('-');
            $table->string('Position', 100)->default('-');
            $table->string('OJTCodeNo', 50)->nullable();
            $table->string('OJTEffDate', 50)->nullable();
            $table->string('Grade', 20)->nullable();
            $table->string('Status', 20)->nullable();
            $table->string('AddUser', 100)->nullable();
            $table->dateTime('AddDate')->nullable();
            $table->dateTime('AddTime')->nullable();
            $table->string('EditUser', 100)->nullable();
            $table->dateTime('EditDate')->nullable();
            $table->dateTime('EditTime')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('IN_0150H');
    }
};
