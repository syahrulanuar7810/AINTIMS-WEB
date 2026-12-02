<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalOjtTopicH extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'IN_0150H';

    protected $fillable = [
        'TopicNo', 'DivCode', 'DeptCode', 'SectCode', 'SubSectCode', 'UnitCode',
        'Position', 'OJTCodeNo', 'OJTEffDate', 'Grade', 'Status',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
