<?php

namespace App\Models\Exams;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttemptOption extends Model
{
    protected $table = 'exam_attempt_options';

    protected $fillable = [
        'exam_attempt_question_id',
        'source_answer_option_id',
        'content_snapshot',
        'image_path_snapshot',
        'is_correct_snapshot',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_attempt_question_id' => 'integer',
            'source_answer_option_id' => 'integer',
            'is_correct_snapshot' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function sourceAnswerOption(): BelongsTo
    {
        return $this->belongsTo(AnswerOption::class, 'source_answer_option_id');
    }

    public function examAttemptQuestion(): BelongsTo
    {
        return $this->belongsTo(ExamAttemptQuestion::class, 'exam_attempt_question_id');
    }

    public function examAnswers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'selected_option_id');
    }
}
