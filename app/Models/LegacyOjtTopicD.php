<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyOjtTopicD extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'IN_0150D';
    public $incrementing = false;
    public $timestamps = false;
    protected $primaryKey = null;

    protected $fillable = [
        'TopicNo', 'Evaluation',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
