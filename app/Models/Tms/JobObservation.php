<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Pemerhatian Tempat Kerja TMS — pengepala penilaian lantai penyelia.
 *
 * @property int    $id
 * @property int    $user_training_id
 * @property string $supervisor_emp_no
 * @property string $overall_result   COMPETENT | NOT_YET_COMPETENT | PENDING
 * @property float  $compliance_rate
 */
class JobObservation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tms_job_observations';

    protected $fillable = [
        'user_training_id', 'supervisor_emp_no', 'supervisor_name',
        'observation_number', 'evaluation_date', 'evaluation_location',
        'overall_result', 'total_tasks', 'compliant_tasks', 'compliance_rate',
        'resit_date', 'supervisor_notes',
        'signed_by_supervisor', 'signed_at',
    ];

    protected $casts = [
        'observation_number' => 'integer',
        'ainedu_observation_id' => 'integer',
        'evaluation_date'    => 'datetime',
        'resit_date'         => 'date',
        'signed_at'          => 'datetime',
        'total_tasks'        => 'integer',
        'compliant_tasks'    => 'integer',
        'compliance_rate'    => 'float',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function userTraining()
    {
        return $this->belongsTo(UserTraining::class, 'user_training_id');
    }

    public function checklists()
    {
        return $this->hasMany(JobObservationChecklist::class, 'observation_id')
            ->orderBy('sort_order');
    }

    // ── Pembantu (Helpers) ───────────────────────────────────────────────────

    /**
     * Kira semula compliance_rate daripada item senarai semak dan tetapkan overall_result.
     */
    public function recalculateResult(): void
    {
        $total     = $this->checklists()->count();
        $compliant = $this->checklists()->where('is_compliant', true)->count();
        $rate      = $total > 0 ? round(($compliant / $total) * 100, 2) : 0;

        // Pematuhan 100% diperlukan untuk KOMPETEN (COMPETENT)
        $result = ($compliant === $total && $total > 0) ? 'COMPETENT' : 'NOT_YET_COMPETENT';

        $this->update([
            'total_tasks'     => $total,
            'compliant_tasks' => $compliant,
            'compliance_rate' => $rate,
            'overall_result'  => $result,
        ]);
    }

    public function isCompetent(): bool
    {
        return $this->overall_result === 'COMPETENT';
    }
}

// ─────────────────────────────────────────────────────────────────────────────

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Item Senarai Semak Pemerhatian Tempat Kerja TMS — tugasan rubrik individu.
 */
class JobObservationChecklist extends Model
{
    use HasFactory;

    protected $table = 'tms_job_observation_checklists';

    protected $fillable = [
        'observation_id', 'sort_order', 'task_description', 'criteria',
        'result', 'is_compliant', 'remarks',
    ];

    protected $casts = [
        'sort_order'   => 'integer',
        'is_compliant' => 'boolean',
        'portal_score' => 'integer',
    ];

    public function observation()
    {
        return $this->belongsTo(JobObservation::class, 'observation_id');
    }
}
