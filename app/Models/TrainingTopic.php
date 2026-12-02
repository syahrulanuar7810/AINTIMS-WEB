<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TrainingTopic extends Model
{
    use SoftDeletes;

    protected $table = 'training_topics';

    protected $fillable = [
        'topic_no',
        'title',
        'category',
        'sop_no',
        'frequency',
        'frequency_months',
        'evaluation_method',
        'passing_score',
        'time_limit_minutes',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'frequency_months' => 'integer',
        'passing_score' => 'integer',
        'time_limit_minutes' => 'integer',
    ];

    /**
     * Hubungan ke Program OJT yang menggunakan Topik ini.
     */
    public function ojtPrograms(): BelongsToMany
    {
        return $this->belongsToMany(
            OjtProgram::class,
            'ojt_curriculum',
            'topic_no',
            'ojt_code',
            'topic_no',
            'ojt_code'
        )->withPivot(['sequence_order', 'is_mandatory', 'frequency_override', 'frequency_months_override'])
         ->withTimestamps();
    }

    /**
     * Hubungan ke entri pemetaan kurikulum.
     */
    public function curriculumEntries(): HasMany
    {
        return $this->hasMany(OjtCurriculum::class, 'topic_no', 'topic_no');
    }

    /**
     * Hubungan ke kuiz.
     */
    public function quiz()
    {
        return $this->hasOne(Quiz::class, 'trs', 'topic_no');
    }
}
