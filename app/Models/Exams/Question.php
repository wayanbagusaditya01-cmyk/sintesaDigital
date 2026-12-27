<?php

namespace App\Models\Exams;

use App\Models\Core\Subject;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $table = 'questions';

    protected $fillable = [
        'subject_id',
        'created_by',
        'question_package_id',
        'question_type',
        'content',
        'image_path',
        'description',
        'grading_guide',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'subject_id' => 'integer',
            'created_by' => 'integer',
            'question_package_id' => 'integer',
        ];
    }

    public function questionPackage(): BelongsTo
    {
        return $this->belongsTo(QuestionPackage::class, 'question_package_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'created_by');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function answerOptions(): HasMany
    {
        return $this->hasMany(AnswerOption::class, 'question_id');
    }

    public function examQuestionItems(): HasMany
    {
        return $this->hasMany(ExamQuestionItem::class, 'question_id');
    }

    public function examAttemptQuestions(): HasMany
    {
        return $this->hasMany(ExamAttemptQuestion::class, 'source_question_id');
    }
}
