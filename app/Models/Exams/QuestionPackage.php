<?php

namespace App\Models\Exams;

use App\Models\Core\Subject;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionPackage extends Model
{
    protected $table = 'question_packages';

    protected $fillable = [
        'teacher_profile_id',
        'subject_id',
        'name',
        'normalized_name',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'teacher_profile_id' => 'integer',
            'subject_id' => 'integer',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'question_package_id');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'question_package_id');
    }
}
