<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalOjtTopicB extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'IN_0150B';

    protected $fillable = [
        'TopicNo', 'DivCode', 'DeptCode', 'SectCode', 'SubSectCode', 'UnitCode',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
