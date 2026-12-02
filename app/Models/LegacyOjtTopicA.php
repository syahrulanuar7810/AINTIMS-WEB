<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyOjtTopicA extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'IN_0150A';
    protected $primaryKey = 'TopicNo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'TopicNo', 'Topic', 'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
