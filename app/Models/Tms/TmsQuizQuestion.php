<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Soalan Kuiz TMS — menyokong MCQ, MCQ_MULTI, TRUE_FALSE, SHORT_ANSWER.
 */
class TmsQuizQuestion extends Model
{
    use HasFactory;

    protected $table = 'tms_quiz_questions';

    protected $fillable = [
        'quiz_id', 'question_text', 'question_type',
        'points', 'sort_order', 'correct_answer', 'is_active',
    ];

    protected $casts = [
        'points'         => 'integer',
        'sort_order'     => 'integer',
        'correct_answer' => 'array',   // JSON: [0, 2] untuk pelbagai, atau ["model answer"] untuk pendek
        'is_active'      => 'boolean',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function quiz()
    {
        return $this->belongsTo(TmsQuiz::class, 'quiz_id');
    }

    public function options()
    {
        return $this->hasMany(TmsQuizOption::class, 'question_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function responses()
    {
        return $this->hasMany(TmsQuizResponse::class, 'question_id');
    }

    // ── Pembantu (Helpers) ───────────────────────────────────────────────────

    public function isMultiAnswer(): bool
    {
        return $this->question_type === 'MCQ_MULTI';
    }

    public function isShortAnswer(): bool
    {
        return $this->question_type === 'SHORT_ANSWER';
    }

    public function requiresManualGrading(): bool
    {
        return $this->isShortAnswer();
    }

    /**
     * Dapatkan indeks pilihan yang betul untuk MCQ/MCQ_MULTI.
     */
    public function getCorrectIndices(): array
    {
        if ($this->isShortAnswer()) {
            return [];
        }
        return array_map('intval', (array) ($this->correct_answer ?? []));
    }
}

// ─────────────────────────────────────────────────────────────────────────────

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Pilihan Kuiz TMS — satu pilihan jawapan yang boleh dipilih untuk sesuatu soalan.
 */
class TmsQuizOption extends Model
{
    use HasFactory;

    protected $table = 'tms_quiz_options';

    protected $fillable = [
        'question_id', 'option_text', 'is_correct', 'sort_order',
    ];

    protected $casts = [
        'is_correct'  => 'boolean',
        'sort_order'  => 'integer',
    ];

    public function question()
    {
        return $this->belongsTo(TmsQuizQuestion::class, 'question_id');
    }
}
