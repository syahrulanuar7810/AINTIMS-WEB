<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Percubaan Kuiz TMS — satu rekod bagi setiap individu bagi setiap percubaan.
 * Diselaraskan ke quiz_attempts legasi melalui TmsQuizAttemptObserver.
 */
class TmsQuizAttempt extends Model
{
    use HasFactory;

    protected $table = 'tms_quiz_attempts';

    protected $fillable = [
        'user_training_id', 'quiz_id', 'legacy_attempt_id',
        'attempt_number', 'score_obtained', 'total_marks', 'percentage',
        'status', 'is_passed', 'is_finalized',
        'marked_by_emp_no', 'marked_at', 'trainer_remarks',
        'started_at', 'submitted_at',
    ];

    protected $casts = [
        'attempt_number' => 'integer',
        'score_obtained' => 'float',
        'total_marks'    => 'float',
        'percentage'     => 'float',
        'is_passed'      => 'boolean',
        'is_finalized'   => 'boolean',
        'marked_at'      => 'datetime',
        'started_at'     => 'datetime',
        'submitted_at'   => 'datetime',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function userTraining()
    {
        return $this->belongsTo(UserTraining::class, 'user_training_id');
    }

    public function quiz()
    {
        return $this->belongsTo(TmsQuiz::class, 'quiz_id');
    }

    public function responses()
    {
        return $this->hasMany(TmsQuizResponse::class, 'attempt_id');
    }

    // ── Pembantu (Helpers) ───────────────────────────────────────────────────

    /**
     * Kira semula markah daripada semua jawapan yang telah dinilai dan kemaskini status percubaan.
     */
    public function recalculateScore(): void
    {
        $totalMarks   = $this->quiz->total_marks;
        $scoredMarks  = $this->responses()->sum('marks_awarded');
        $percentage   = $totalMarks > 0 ? round(($scoredMarks / $totalMarks) * 100, 2) : 0;
        $passed       = $percentage >= $this->quiz->passing_score;

        $this->update([
            'score_obtained' => $scoredMarks,
            'total_marks'    => $totalMarks,
            'percentage'     => $percentage,
            'is_passed'      => $passed,
            'status'         => $passed ? 'PASSED' : 'FAILED',
        ]);
    }

    /**
     * Adakah semua jawapan pendek telah dinilai secara manual?
     */
    public function allShortAnswersGraded(): bool
    {
        return !$this->responses()
            ->whereHas('question', fn($q) => $q->where('question_type', 'SHORT_ANSWER'))
            ->whereNull('is_correct')
            ->exists();
    }
}

// ─────────────────────────────────────────────────────────────────────────────

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Respons Kuiz TMS — jawapan bagi setiap soalan dalam suatu percubaan.
 */
class TmsQuizResponse extends Model
{
    use HasFactory;

    protected $table = 'tms_quiz_responses';

    protected $fillable = [
        'attempt_id', 'question_id',
        'selected_option_ids', 'text_response',
        'marks_awarded', 'is_correct', 'grader_note',
    ];

    protected $casts = [
        'selected_option_ids' => 'array',
        'marks_awarded'       => 'float',
        'is_correct'          => 'boolean',
    ];

    public function attempt()
    {
        return $this->belongsTo(TmsQuizAttempt::class, 'attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(TmsQuizQuestion::class, 'question_id');
    }
}
