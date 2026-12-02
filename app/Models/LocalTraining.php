<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;

/**
 * @property string $TRS
 * @property string $TName
 * @property string $TSDate
 * @property string $TEDate
 * @property string $TSTime
 * @property string $TETime
 * @property string $Venue
 * @property string $TrainerType
 * @property string $Trainer
 * @property string $Target
 * @property int $Register
 * @property int $Actual
 * @property string $Status
 * @property string $TEE_Status
 * @property string $methodology
 * @property int $observation_period
 * @property string $AddUser
 * @property string $EditUser
 */
class LocalTraining extends Model
{
    use SoftDeletes, LogsActivity;
    protected $table = 'HR_0026';
    protected $primaryKey = 'TRS';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'TRS', 'TName', 'TSDate', 'TEDate', 'TSTime', 'TETime', 'Venue', 
        'TrainerType', 'Trainer', 'Target', 'Register', 'Actual', 
        'Status', 'TEE_Status', 'methodology', 'observation_period', 'OJTNo', 'BudgetCategory', 'TrainerFee', 
        'CancelReason', 'PostponedDate', 'AddUser', 'EditUser',
        'training_type', 'training_category', 'delivery_mode', 'required_form_code',
    ];

    public function participants()
    {
        return $this->hasMany(LocalParticipant::class, 'TRS', 'TRS');
    }

    public function getTrainerNameAttribute()
    {
        if (!$this->Trainer) return 'N/A';
        try {
            $employee = \Illuminate\Support\Facades\DB::table('SY_0100')
                ->where('EmpNo', trim($this->Trainer))
                ->orWhere('empno', trim($this->Trainer))
                ->first();
            if ($employee) {
                return trim($employee->empname ?? $employee->EmpName ?? $employee->Name ?? $employee->name ?? $this->Trainer);
            }
        } catch (\Exception $e) {}
        return $this->Trainer;
    }

    public function getTTitleAttribute()
    {
        return $this->TName;
    }
}
