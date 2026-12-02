<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyOjtTopicE extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'IN_0150E';
    public $incrementing = false;
    public $timestamps = false;
    protected $primaryKey = null;

    protected $fillable = [
        'TopicNo', 'Grade', 'DivCode', 'DeptCode', 'SectCode', 'SubSectCode', 'UnitCode',
        'G1', 'G2', 'G3', 'G4', 'G5', 'G6', 'G7', 'G8', 'G9', 'G10', 'G11', 'G12',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
