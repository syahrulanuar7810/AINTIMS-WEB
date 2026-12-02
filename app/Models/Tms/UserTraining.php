<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\LocalParticipant;

/**
 * Latihan Pengguna TMS — rekod pendaftaran setiap individu.
 * Mencerminkan / menyelaraskan ke HR_0027 legasi melalui UserTrainingObserver.
 *
 * @property int    $id
 * @property int    $session_id
 * @property string $emp_no
 * @property string $overall_status  IN_PROGRESS | PASSED | FAILED | RE_SIT_REQUIRED | INCOMPLETE
 */
class UserTraining extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tms_user_trainings';

    protected $fillable = [
        'session_id', 'emp_no', 'legacy_trs',
        'attendance_status', 'overall_status',
        'quiz_score', 'quiz_status', 'quiz_remarks',
        'ojt_score', 'ojt_status', 'ojt_remarks',
        'resit_count', 'resit_deadline',
        'certificate_url', 'certificate_original_name', 'certificate_uploaded_at',
        'trainer_rating', 'training_rating',
        'verification_remarks', 'verification_status',
        'is_verified', 'verified_by', 'verified_at',
        'completion_date', 'registered_by', 'notes',
    ];

    protected $casts = [
        'quiz_score'              => 'float',
        'ojt_score'               => 'float',
        'resit_count'             => 'integer',
        'resit_deadline'          => 'date',
        'certificate_uploaded_at' => 'datetime',
        'is_verified'             => 'boolean',
        'verified_at'             => 'datetime',
        'completion_date'         => 'datetime',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function session()
    {
        return $this->belongsTo(TrainingSession::class, 'session_id');
    }

    public function quizAttempts()
    {
        return $this->hasMany(TmsQuizAttempt::class, 'user_training_id');
    }

    public function latestQuizAttempt()
    {
        return $this->hasOne(TmsQuizAttempt::class, 'user_training_id')
            ->latestOfMany('attempt_number');
    }

    public function jobObservations()
    {
        return $this->hasMany(JobObservation::class, 'user_training_id');
    }

    public function latestObservation()
    {
        return $this->hasOne(JobObservation::class, 'user_training_id')
            ->latestOfMany('observation_number');
    }

    public function teeEvaluation()
    {
        return $this->hasOne(TeeEvaluation::class, 'user_training_id');
    }

    /**
     * Rekod peserta HR_0027 legasi — untuk membaca data legasi.
     */
    public function legacyParticipant()
    {
        return $this->belongsTo(LocalParticipant::class, 'emp_no', 'EmpNo')
            ->where('TRS', $this->legacy_trs);
    }

    // ── Skop (Scopes) ────────────────────────────────────────────────────────

    public function scopePassed($query)
    {
        return $query->where('overall_status', 'PASSED');
    }

    public function scopeFailed($query)
    {
        return $query->where('overall_status', 'FAILED');
    }

    public function scopeNeedsResit($query)
    {
        return $query->where('overall_status', 'RE_SIT_REQUIRED');
    }

    // ── Pembantu (Helpers) ───────────────────────────────────────────────────

    /**
     * Tambah kiraan percubaan semula (re-sit) dan tetapkan tarikh akhir.
     */
    public function recordResit(int $windowDays = 5): void
    {
        $this->increment('resit_count');
        $this->update([
            'resit_deadline'  => now()->addDays($windowDays),
            'overall_status'  => 'RE_SIT_REQUIRED',
        ]);
    }

    /**
     * Adakah pelatih telah melebihi had bilangan percubaan semula yang dibenarkan?
     */
    public function hasExceededResits(int $maxResits): bool
    {
        return $this->resit_count >= $maxResits;
    }
}
