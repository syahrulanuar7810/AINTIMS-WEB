<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyOjtTopicChangeLog extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'IN_0151';
    
    protected $primaryKey = 'TopicNo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'TopicNo', 'SeqNo', 'OldTopicDesc', 'NewTopicDesc', 'Justification',
        'Requestedby', 'ChangeBy', 'ChangeDate', 'ChangeTime', 'EffDate'
    ];
}
