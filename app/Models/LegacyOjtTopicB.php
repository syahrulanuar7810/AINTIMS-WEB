<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyOjtTopicB extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'IN_0150B';
    public $incrementing = false;
    public $timestamps = false;
    protected $primaryKey = null;

    protected $fillable = [
        'TopicNo', 'DivCode', 'DeptCode', 'SectCode', 'SubSectCode', 'UnitCode',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
