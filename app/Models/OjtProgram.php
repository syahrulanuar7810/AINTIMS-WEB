<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OjtProgram extends Model
{
    use SoftDeletes;

    protected $table = 'ojt_programs';

    protected $fillable = [
        'ojt_code',
        'title',
        'division_code',
        'dept_code',
        'section_code',
        'subsect_code',
        'unit_code',
        'position',
        'min_grade',
        'max_grade',
        'effective_date',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
    ];

    /**
     * Hubungan ke Topik Latihan dalam sukatan pelajaran OJT ini.
     */
    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(
            TrainingTopic::class,
            'ojt_curriculum',
            'ojt_code',
            'topic_no',
            'ojt_code',
            'topic_no'
        )->withPivot(['sequence_order', 'is_mandatory', 'frequency_override', 'frequency_months_override'])
         ->orderBy('ojt_curriculum.sequence_order', 'asc')
         ->withTimestamps();
    }

    /**
     * Entri pemetaan kurikulum.
     */
    public function curriculum(): HasMany
    {
        return $this->hasMany(OjtCurriculum::class, 'ojt_code', 'ojt_code')
            ->orderBy('sequence_order', 'asc');
    }
}
