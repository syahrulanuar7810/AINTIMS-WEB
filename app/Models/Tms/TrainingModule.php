<?php

namespace App\Models\Tms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Modul Latihan TMS — katalog kanonikal bagi semua program latihan.
 *
 * @property int    $id
 * @property string $code
 * @property string $title
 * @property string $category   INTERNAL | EXTERNAL
 * @property string $sub_type   OJT_QUIZ | OJT_OBSERVATION | COMPULSORY_GMP | EXTERNAL_THIRD_PARTY | EXTERNAL_GENERAL
 * @property float  $passing_score
 * @property int    $max_resits
 * @property int    $resit_window_days
 * @property bool   $tee_required
 * @property int    $tee_due_days
 * @property bool   $is_active
 */
class TrainingModule extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tms_training_modules';

    protected $fillable = [
        'code', 'title', 'description', 'category', 'sub_type',
        'passing_score', 'max_resits', 'resit_window_days',
        'tee_required', 'tee_due_days', 'external_provider_name',
        'is_active', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'passing_score'    => 'float',
        'max_resits'       => 'integer',
        'resit_window_days'=> 'integer',
        'tee_required'     => 'boolean',
        'tee_due_days'     => 'integer',
        'is_active'        => 'boolean',
    ];

    // ── Hubungan (Relationships) ─────────────────────────────────────────────

    public function sessions()
    {
        return $this->hasMany(TrainingSession::class, 'module_id');
    }

    // ── Skop (Scopes) ────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInternal($query)
    {
        return $query->where('category', 'INTERNAL');
    }

    public function scopeExternal($query)
    {
        return $query->where('category', 'EXTERNAL');
    }

    public function scopeCompulsory($query)
    {
        return $query->where('sub_type', 'COMPULSORY_GMP');
    }

    public function scopeRequiresTee($query)
    {
        return $query->where('tee_required', true);
    }

    // ── Pembantu (Helpers) ───────────────────────────────────────────────────

    /**
     * Label sub_type yang mudah dibaca oleh manusia.
     */
    public function getSubTypeLabelAttribute(): string
    {
        return match($this->sub_type) {
            'OJT_QUIZ'             => 'OJT — Quiz Assessment',
            'OJT_OBSERVATION'      => 'OJT — Job Observation',
            'COMPULSORY_GMP'       => 'Compulsory (GMP / Compliance)',
            'EXTERNAL_THIRD_PARTY' => 'External — Third Party / Seminar',
            'EXTERNAL_GENERAL'     => 'External — General Workshop',
            default                => $this->sub_type,
        };
    }
}
