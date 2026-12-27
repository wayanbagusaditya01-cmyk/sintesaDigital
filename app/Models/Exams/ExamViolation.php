<?php

namespace App\Models\Exams;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamViolation extends Model
{
    protected $table = 'exam_violations';

    protected $fillable = [
        'exam_attempt_id',
        'event_type',
        'details',
        'metadata',
        'reported_by',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_attempt_id' => 'integer',
            'metadata' => 'array',
            'reported_by' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }
}
