<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;

/**
 * @property int $teid
 * @property string $refnum
 * @property string $fullname
 * @property string $empno
 * @property string|null $div
 * @property string $dept
 * @property string $sec
 * @property string|null $subsec
 * @property string|null $unit
 * @property string $tcategory
 * @property string $topic
 * @property string $entryin
 * @property string $entryout
 * @property string $tduration
 * @property string|null $trainer_type
 * @property string|null $trainer_id
 * @property string|null $trainer_name
 * @property string $radiocom
 * @property string|null $tresult
 * @property string|null $range
 * @property string|null $range2
 * @property string|null $range3
 * @property string|null $range4
 * @property string|null $range5
 * @property string|null $range6
 * @property string|null $evaluator
 * @property string|null $remarkhr
 * @property string|null $totaleffective
 * @property string $status
 * @property string $dtissued
 * @property string $duedate
 * @property string $ename
 * @property string $eemp
 * @property string $eemail
 * @property string|null $dtevaluate
 */
class Evaluation extends Model
{
    use SoftDeletes, LogsActivity;
    protected $connection = 'mysql';
    protected $table = 'te_0001';
    protected $primaryKey = 'teid';
    public $timestamps = false;

    protected $fillable = [
        'refnum', 'fullname', 'empno', 'div', 'dept', 'sec', 'subsec', 'unit',
        'tcategory', 'topic', 'entryin', 'entryout', 'tduration', 
        'trainer_type', 'trainer_id', 'trainer_name',
        'radiocom',
        'tresult', 'range', 'range2', 'range3', 'range4', 'range5', 'range6',
        'evaluator', 'remarkhr', 'totaleffective', 'status', 'dtissued',
        'duedate', 'ename', 'eemp', 'eemail', 'dtevaluate'
    ];
}
