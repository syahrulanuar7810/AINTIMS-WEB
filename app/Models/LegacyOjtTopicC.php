<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyOjtTopicC extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'IN_0150C';
    public $incrementing = false;
    public $timestamps = false;
    protected $primaryKey = null;

    protected $fillable = [
        'TopicNo', 'Frequency',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
