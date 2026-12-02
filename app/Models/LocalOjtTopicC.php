<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalOjtTopicC extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'IN_0150C';

    protected $fillable = [
        'TopicNo', 'Frequency',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
