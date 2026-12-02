<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    // Sambungan MySQL tempatan
    protected $connection = 'mysql';
    protected $table = 'employees';

    protected $fillable = [
        'emp_no', 'name', 'division_code', 'department_code', 'section_code', 
        'subsection_code', 'unit_code', 'supervisor_no', 'email', 'is_active'
    ];

    /**
     * Dapatkan nama penyelia daripada jadual tempatan.
     */
    public function supervisor()
    {
        return $this->hasOne(Employee::class, 'emp_no', 'supervisor_no');
    }
}
