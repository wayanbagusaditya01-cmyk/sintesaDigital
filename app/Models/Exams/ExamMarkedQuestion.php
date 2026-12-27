<?php

namespace App\Models\Exams;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamMarkedQuestion extends Model
{
    protected $table = 'exam_marked_questions';

    protected $fillable = [
        'exam_attempt_question_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_attempt_question_id' => 'integer',
        ];
    }

    public function examAttemptQuestion(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptQuestion::class, 'exam_attempt_question_id');
    }
}
