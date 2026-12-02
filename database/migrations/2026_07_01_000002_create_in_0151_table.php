<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('IN_0151', function (Blueprint $table) {
            $table->string('TopicNo', 20);
            $table->integer('SeqNo');
            $table->string('OldTopicDesc', 255)->nullable();
            $table->string('NewTopicDesc', 255)->nullable();
            $table->string('Justification', 255)->nullable();
            $table->string('Requestedby', 100)->nullable();
            $table->string('ChangeBy', 100)->nullable();
            $table->string('ChangeDate', 50)->nullable();
            $table->string('ChangeTime', 50)->nullable();
            $table->string('EffDate', 50)->nullable();
            
            $table->primary(['TopicNo', 'SeqNo']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('IN_0151');
    }
};
