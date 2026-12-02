<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocalOjtTopicChangeLog extends Model
{
    protected $connection = 'mysql';
    protected $table = 'IN_0151';
    
    protected $primaryKey = 'TopicNo';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'TopicNo', 'SeqNo', 'OldTopicDesc', 'NewTopicDesc', 'Justification',
        'Requestedby', 'ChangeBy', 'ChangeDate', 'ChangeTime', 'EffDate'
    ];
}
