<?php

namespace App\Models\Exams;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAccessRequest extends Model
{
    protected $table = 'exam_access_requests';

    protected $fillable = [
        'exam_attempt_id',
        'reason',
        'status',
        'reviewed_by',
        'requested_at',
        'reviewed_at',
        'decision_notes',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_attempt_id' => 'integer',
            'reviewed_by' => 'integer',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }
}
