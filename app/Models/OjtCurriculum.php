<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OjtCurriculum extends Model
{
    protected $table = 'ojt_curriculum';

    protected $fillable = [
        'ojt_code',
        'topic_no',
        'sequence_order',
        'is_mandatory',
        'frequency_override',
        'frequency_months_override',
    ];

    protected $casts = [
        'sequence_order' => 'integer',
        'is_mandatory' => 'boolean',
        'frequency_months_override' => 'integer',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(OjtProgram::class, 'ojt_code', 'ojt_code');
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(TrainingTopic::class, 'topic_no', 'topic_no');
    }
}
