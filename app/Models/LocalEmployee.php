<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalEmployee extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'sy_0100';
    protected $primaryKey = 'EmpNo';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'EmpNo', 'EmpName', 'badgeno', 'badgeno1', 'clocking', 'titlecode', 'prefername',
        'homeadd', 'homecode', 'Post', 'seccode', 'subseccode', 'grpcode', 'gradecode',
        'status', 'housephone', 'handphone', 'Email', 'JoinDate', 'ethniccode', 'gender',
        'misccode1', 'marital', 'nationcode', 'acadcode', 'birthdate', 'icnew', 'icold',
        'epfno', 'socsono', 'passport', 'passdate', 'wpermit', 'permitdate', 'probation',
        'ConfirmStatus', 'ConfirmDate', 'reason', 'Resign', 'retire', 'retiredate', 'retireage',
        'branchcode', 'contname', 'contrelate', 'conthouse', 'contoffice', 'conthphone',
        'AReader', 'AReader2', 'AReader3', 'Grade', 'Parade', 'ParadeEffectiveDt',
        'ResignStatus', 'MedicalCheckUp', 'MedicalDate', 'supercode'
    ];

    /**
     * Pengakses atribut tidak sensitif huruf besar/kecil.
     */
    public function getEmpNameAttribute()
    {
        return $this->attributes['EmpName'] ?? $this->attributes['empname'] ?? $this->attributes['fullname'] ?? '';
    }

    public function getEmpnoAttribute()
    {
        return $this->attributes['EmpNo'] ?? $this->attributes['empno'] ?? '';
    }

    public function getDeptAttribute()
    {
        return $this->attributes['Dept'] ?? $this->attributes['dept'] ?? $this->attributes['deptcode'] ?? '';
    }

    public function getPostAttribute()
    {
        return $this->attributes['Post'] ?? $this->attributes['post'] ?? $this->attributes['postcode'] ?? $this->attributes['position'] ?? '';
    }

    /**
     * Dapatkan penyelia daripada jadual cermin tempatan.
     */
    public function supervisor()
    {
        return $this->hasOne(LocalEmployee::class, 'EmpNo', 'supercode');
    }
}
