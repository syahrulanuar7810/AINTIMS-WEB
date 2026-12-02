<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CleanroomQualification extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'cleanroom_qualifications';

    protected $fillable = [
        'emp_no',
        'qualify_type',
        'grade',
        'status',
        'qualification_date',
        'expiry_date',
        'checklist_data',
        'prepared_by',
        'checked_by',
        'approved_by',
        'verified_by_microbiologist',
        'acknowledged_by_hr',
        'esign_purpose',
    ];

    protected $casts = [
        'checklist_data' => 'array',
        'qualification_date' => 'date',
        'expiry_date' => 'date',
    ];

    /**
     * Dapatkan butiran pekerja tempatan.
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'emp_no', 'emp_no');
    }

    /**
     * Dapatkan butiran pekerja legasi daripada SQLSRV SY_0100.
     */
    public function legacyEmployee()
    {
        return $this->belongsTo(LegacyEmployee::class, 'emp_no', 'empno');
    }

    /**
     * Skop pertanyaan untuk menyertakan kelayakan aktif sahaja.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'ACTIVE')
            ->where('expiry_date', '>=', now()->toDateString());
    }

    /**
     * Skop pertanyaan untuk menyertakan kelayakan yang telah tamat tempoh sahaja.
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'EXPIRED')
            ->orWhere('expiry_date', '<', now()->toDateString());
    }
}
