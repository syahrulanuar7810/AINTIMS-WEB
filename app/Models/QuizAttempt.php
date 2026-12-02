<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $table = 'quiz_attempts';

    protected $fillable = [
        'quiz_id',
        'trs',
        'emp_no',
        'score',
        'total_points',
        'percentage',
        'status',
        'answers_json',
        'started_at',
        'submitted_at',
        'is_finalized',
    ];

    protected $casts = [
        'score' => 'float',
        'total_points' => 'float',
        'percentage' => 'float',
        'answers_json' => 'array',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'is_finalized' => 'boolean',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }
}
