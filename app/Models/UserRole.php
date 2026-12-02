<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    // Ditetapkan secara eksplisit kepada mysql bagi mengelakkan kekeliruan antara pangkalan data
    protected $connection = 'mysql';
    protected $table = 'user_roles';
    
    protected $fillable = [
        'emp_no',
        'role'
    ];
}
