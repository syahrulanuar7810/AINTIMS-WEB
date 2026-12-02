<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tms_ojt_checklist_templates')) {
            Schema::create('tms_ojt_checklist_templates', function (Blueprint $table) {
                $table->id();
                $table->string('trs', 50)->index();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->string('task_description', 500);
                $table->string('criteria', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tms_ojt_checklist_templates');
    }
};
