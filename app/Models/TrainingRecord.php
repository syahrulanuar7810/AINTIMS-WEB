<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingRecord extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'HR_0020';
    public $timestamps = false;

    // Jadual ini tidak mempunyai kunci primer tunggal bertambah (auto-incrementing) standard
    public $incrementing = false;

    protected $fillable = [
        'EmpNo', 'Title', 'TDate', 'TopicNo', 'NOD', 'Cost', 'Venue', 'Trainer', 'Period', 'Category', 'Status', 'TEE_Status'
    ];
}
