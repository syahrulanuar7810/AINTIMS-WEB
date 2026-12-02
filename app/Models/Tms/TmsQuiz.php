<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Kuiz TMS — satu kuiz bagi setiap sesi latihan.
 * Diselaraskan ke jadual kuiz legasi melalui TmsQuizObserver.
 */
class TmsQuiz extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tms_quizzes';

    protected $fillable = [
        'session_id', 'legacy_quiz_id', 'title', 'description',
        'passing_score', 'time_limit_minutes', 'allow_retake',
        'is_active', 'total_marks', 'created_by',
    ];

    protected $casts = [
        'passing_score'       => 'float',
        'time_limit_minutes'  => 'integer',
        'allow_retake'        => 'boolean',
        'is_active'           => 'boolean',
        'total_marks'         => 'integer',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function session()
    {
        return $this->belongsTo(TrainingSession::class, 'session_id');
    }

    public function questions()
    {
        return $this->hasMany(TmsQuizQuestion::class, 'quiz_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function allQuestions()
    {
        return $this->hasMany(TmsQuizQuestion::class, 'quiz_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function attempts()
    {
        return $this->hasMany(TmsQuizAttempt::class, 'quiz_id');
    }

    // ── Pembantu (Helpers) ───────────────────────────────────────────────────

    /**
     * Kira semula dan simpan total_marks daripada semua soalan aktif.
     */
    public function recalculateTotalMarks(): void
    {
        $total = $this->questions()->sum('points');
        $this->update(['total_marks' => $total]);
    }

    /**
     * Adakah kuiz ini mempunyai sebarang soalan JAWAPAN_PENDEK (SHORT_ANSWER)?
     */
    public function requiresManualGrading(): bool
    {
        return $this->questions()->where('question_type', 'SHORT_ANSWER')->exists();
    }
}
