<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalOjtTopicD extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'IN_0150D';

    protected $fillable = [
        'TopicNo', 'Evaluation',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
