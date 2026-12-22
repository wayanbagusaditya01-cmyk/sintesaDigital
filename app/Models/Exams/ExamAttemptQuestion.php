<?php

namespace App\Models\Exams;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExamAttemptQuestion extends Model
{
    protected $table = 'exam_attempt_questions';

    protected $fillable = [
        'exam_attempt_id',
        'exam_question_item_id',
        'source_question_id',
        'question_number',
        'question_type_snapshot',
        'content_snapshot',
        'image_path_snapshot',
        'grading_guide_snapshot',
        'score_weight',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_attempt_id' => 'integer',
            'exam_question_item_id' => 'integer',
            'source_question_id' => 'integer',
            'question_number' => 'integer',
            'score_weight' => 'decimal:2',
        ];
    }

    public function sourceQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'source_question_id');
    }

    public function examQuestionItem(): BelongsTo
    {
        return $this->belongsTo(ExamQuestionItem::class, 'exam_question_item_id');
    }

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function examAttemptOptions(): HasMany
    {
        return $this->hasMany(ExamAttemptOption::class, 'exam_attempt_question_id');
    }

    public function examAnswer(): HasOne
    {
        return $this->hasOne(ExamAnswer::class, 'exam_attempt_question_id');
    }

    public function examMarkedQuestion(): HasOne
    {
        return $this->hasOne(ExamMarkedQuestion::class, 'exam_attempt_question_id');
    }
}
