<?php

namespace App\Models\Exams;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAnswer extends Model
{
    protected $table = 'exam_answers';

    protected $fillable = [
        'exam_attempt_question_id',
        'selected_option_id',
        'text_answer',
        'automatic_score',
        'manual_score',
        'teacher_feedback',
        'graded_by',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_attempt_question_id' => 'integer',
            'selected_option_id' => 'integer',
            'automatic_score' => 'decimal:2',
            'manual_score' => 'decimal:2',
            'graded_by' => 'integer',
            'graded_at' => 'datetime',
        ];
    }

    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptOption::class, 'selected_option_id');
    }

    public function examAttemptQuestion(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptQuestion::class, 'exam_attempt_question_id');
    }
}
