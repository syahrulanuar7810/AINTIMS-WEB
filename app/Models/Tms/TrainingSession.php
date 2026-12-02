<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\LocalTraining;

/**
 * Sesi Latihan TMS — rekod sesi kanonikal.
 * Mencerminkan / menyelaraskan ke HR_0026 legasi melalui TrainingSessionObserver.
 *
 * @property int    $id
 * @property int    $module_id
 * @property string $legacy_trs
 * @property string $trainer_emp_no
 * @property string $status  PLANNED | IN_PROGRESS | COMPLETED | CANCEL | CANCELLED | POSTPONED
 */
class TrainingSession extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tms_training_sessions';

    protected $fillable = [
        'module_id', 'legacy_trs', 'trainer_emp_no', 'trainer_type',
        'external_provider_name', 'location',
        'start_date', 'end_date', 'start_time', 'end_time',
        'target_pax', 'registered_pax', 'actual_pax',
        'status', 'trainer_fee', 'budget_category',
        'cancel_reason', 'postponed_date',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'start_date'    => 'datetime',
        'end_date'      => 'datetime',
        'postponed_date'=> 'date',
        'target_pax'    => 'integer',
        'registered_pax'=> 'integer',
        'actual_pax'    => 'integer',
        'trainer_fee'   => 'float',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function module()
    {
        return $this->belongsTo(TrainingModule::class, 'module_id');
    }

    public function userTrainings()
    {
        return $this->hasMany(UserTraining::class, 'session_id');
    }

    public function quiz()
    {
        return $this->hasOne(TmsQuiz::class, 'session_id');
    }

    /**
     * Rekod HR_0026 legasi — untuk membaca data legasi.
     * Gunakan ini apabila anda memerlukan medan yang belum ada dalam jadual TMS.
     */
    public function legacyTraining()
    {
        return $this->belongsTo(LocalTraining::class, 'legacy_trs', 'TRS');
    }

    // ── Skop (Scopes) ────────────────────────────────────────────────────────

    public function scopePlanned($query)
    {
        return $query->where('status', 'PLANNED');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'COMPLETED');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_date', '>=', now())->where('status', 'PLANNED');
    }
}
