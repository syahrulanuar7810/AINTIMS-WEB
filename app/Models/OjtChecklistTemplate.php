<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OjtChecklistTemplate extends Model
{
    protected $table = 'tms_ojt_checklist_templates';

    protected $fillable = [
        'trs',
        'sort_order',
        'task_description',
        'criteria',
    ];
}
