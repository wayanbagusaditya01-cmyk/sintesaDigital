<?php

namespace App\Models\Exams;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamQuestionItem extends Model
{
    protected $table = 'exam_question_items';

    protected $fillable = [
        'exam_schedule_id',
        'question_id',
        'question_number',
        'score_weight',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_schedule_id' => 'integer',
            'question_id' => 'integer',
            'question_number' => 'integer',
            'score_weight' => 'decimal:2',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id');
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }

    public function examAttemptQuestions(): HasMany
    {
        return $this->hasMany(ExamAttemptQuestion::class, 'exam_question_item_id');
    }
}
