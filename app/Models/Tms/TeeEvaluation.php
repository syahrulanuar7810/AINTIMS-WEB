<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Penilaian TEE TMS — Penilaian Keberkesanan Latihan.
 * Dicipta secara automatik 60 hari selepas latihan EXTERNAL_THIRD_PARTY ditandakan sebagai LULUS (PASSED).
 * Diselaraskan ke te_0001 legasi melalui TeeEvaluationObserver.
 *
 * @property int    $id
 * @property int    $user_training_id
 * @property string $status   PENDING | COMPLETED | OVERDUE
 * @property date   $due_date
 * @property float  $total_score
 */
class TeeEvaluation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tms_tee_evaluations';

    protected $fillable = [
        'user_training_id', 'legacy_teid',
        'supervisor_emp_no', 'supervisor_name', 'supervisor_email',
        'due_date', 'reminder_sent_at', 'reminders_sent',
        'status',
        'kpi_impact_rating', 'skill_application_rating',
        'knowledge_retention_rating', 'attitude_rating',
        'overall_effectiveness_rating',
        'total_score', 'result',
        'supervisor_comments', 'recommended_followup',
        'evaluated_at',
    ];

    protected $casts = [
        'due_date'                      => 'date',
        'reminder_sent_at'              => 'datetime',
        'reminders_sent'                => 'integer',
        'kpi_impact_rating'             => 'integer',
        'skill_application_rating'      => 'integer',
        'knowledge_retention_rating'    => 'integer',
        'attitude_rating'               => 'integer',
        'overall_effectiveness_rating'  => 'integer',
        'total_score'                   => 'float',
        'evaluated_at'                  => 'datetime',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function userTraining()
    {
        return $this->belongsTo(UserTraining::class, 'user_training_id');
    }

    // ── Skop (Scopes) ────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', 'PENDING');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'OVERDUE');
    }

    public function scopeDueThisWeek($query)
    {
        return $query->where('status', 'PENDING')
            ->whereBetween('due_date', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    // ── Pembantu (Helpers) ───────────────────────────────────────────────────

    /**
     * Kira dan simpan total_score + result selepas penilaian disimpan.
     */
    public function recalculateScore(): void
    {
        $ratings = array_filter([
            $this->kpi_impact_rating,
            $this->skill_application_rating,
            $this->knowledge_retention_rating,
            $this->attitude_rating,
            $this->overall_effectiveness_rating,
        ]);

        if (empty($ratings)) {
            return;
        }

        $avg = round(array_sum($ratings) / count($ratings), 2);

        $result = match(true) {
            $avg >= 4.0 => 'EFFECTIVE',
            $avg >= 3.0 => 'PARTIALLY_EFFECTIVE',
            default     => 'NOT_EFFECTIVE',
        };

        $this->update([
            'total_score'  => $avg,
            'result'       => $result,
            'status'       => 'COMPLETED',
            'evaluated_at' => now(),
        ]);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'PENDING' && $this->due_date->isPast();
    }

    public function getDaysUntilDueAttribute(): int
    {
        return (int) now()->diffInDays($this->due_date, false);
    }
}
