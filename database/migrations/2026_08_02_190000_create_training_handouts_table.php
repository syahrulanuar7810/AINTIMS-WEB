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
        if (!Schema::hasTable('training_handouts')) {
            Schema::create('training_handouts', function (Blueprint $table) {
                $table->id();
                $table->string('trs')->index();
                $table->string('file_name');
                $table->string('original_name');
                $table->string('file_path');
                $table->bigInteger('file_size')->default(0);
                $table->string('mime_type')->nullable();
                $table->string('uploaded_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_handouts');
    }
};
