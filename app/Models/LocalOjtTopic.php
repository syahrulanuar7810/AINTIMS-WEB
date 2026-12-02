<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalOjtTopic extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'IN_0150';
    protected $primaryKey = 'TopicNo';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'TopicNo', 'Topic', 'Category', 'Trainer', 'Provider', 'Division', 'Dept', 'Sect',
        'Sect_Disp', 'Sect_Fill', 'Sect_AClave', 'Sect_Pack',
        'F_New', 'F_Year', 'F_WR', 'F_Oth', 'F_ONote',
        'Eva_NR', 'Eva_Practical', 'Eva_Paper', 'Eva_OJob',
        'Grade1', 'Grade2', 'Grade3', 'Grade4', 'Grade5', 'Grade6', 'Grade7', 'Grade8', 'Grade9',
        'AddUser', 'AddDate', 'AddTime', 'EditUser', 'EditDate', 'EditTime'
    ];
}
