<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalOjtTopicA extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'IN_0150A';
    protected $primaryKey = 'TopicNo';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'TopicNo', 'Topic', 'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
