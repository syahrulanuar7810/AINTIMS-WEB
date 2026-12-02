<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;

class LocalParticipant extends Model
{
    use SoftDeletes, LogsActivity;
    protected $connection = 'mysql';
    protected $table = 'HR_0027';
    // Kunci primer komposit (TRS, EmpNo) tidak disokong secara natif dengan baik oleh Eloquent, 
    // tetapi untuk kes ini kita boleh menguruskannya tanpa PK formal atau menggunakan trait jika perlu.
    // Memandangkan kesederhanaannya, kita hanya menyahaktifkan auto-incrementing.
    public $incrementing = false;
    protected $primaryKey = null;

    /**
     * Set the keys for a save update query (Composite Primary Key protection).
     * Prevents accidental full-table updates when saving composite key models.
     */
    protected function setKeysForSaveQuery($query)
    {
        return $query->where('TRS', $this->getAttribute('TRS'))
                     ->where('EmpNo', $this->getAttribute('EmpNo'));
    }

    protected $fillable = [
        'TRS', 'EmpNo', 'Status', 'attended', 'handout_complete', 'verified_at', 'verified_by',
        'BudgetCategory', 'Fee', 'Year', 'Notes', 'Registered', 'assessment',
        'quiz_score', 'quiz_remarks', 'verification_status', 'is_verified', 
        'trainer_rating', 'training_rating', 'verification_remarks',
        'OJT_Score', 'OJT_Status', 'OJT_Remarks', 'ojt_score', 'ojt_status', 'ojt_remarks'
    ];

    public function training()
    {
        return $this->belongsTo(LocalTraining::class, 'TRS', 'TRS');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmpNo', 'emp_no');
    }
}
