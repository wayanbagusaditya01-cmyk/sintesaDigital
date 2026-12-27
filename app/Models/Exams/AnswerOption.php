<?php

namespace App\Models\Exams;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnswerOption extends Model
{
    protected $table = 'answer_options';

    protected $fillable = [
        'question_id',
        'content',
        'image_path',
        'is_correct',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'question_id' => 'integer',
            'is_correct' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id');
    }

    public function examAttemptOptions(): HasMany
    {
        return $this->hasMany(ExamAttemptOption::class, 'source_answer_option_id');
    }
}
