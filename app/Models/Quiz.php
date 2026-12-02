<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quiz extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'quizzes';

    protected $fillable = [
        'trs',
        'topic_no',
        'title',
        'description',
        'passing_score',
        'time_limit_minutes',
        'is_active',
        'allow_retake',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'allow_retake' => 'boolean',
        'passing_score' => 'integer',
        'time_limit_minutes' => 'integer',
    ];

    public function questions()
    {
        return $this->hasMany(QuizQuestion::class, 'quiz_id')->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class, 'quiz_id');
    }

    public function training()
    {
        return $this->belongsTo(LocalTraining::class, 'trs', 'TRS');
    }
}
