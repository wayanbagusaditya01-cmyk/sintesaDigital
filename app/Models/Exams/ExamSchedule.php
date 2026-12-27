<?php

namespace App\Models\Exams;

use App\Models\Core\AcademicYear;
use App\Models\Core\Semester;
use App\Models\Core\Subject;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSchedule extends Model
{
    protected $table = 'exam_schedules';

    protected $fillable = [
        'created_by',
        'subject_id',
        'academic_year_id',
        'semester_id',
        'question_package_id',
        'makeup_of_schedule_id',
        'title',
        'exam_type',
        'delivery_type',
        'description',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'visibility_status',
        'execution_status',
        'start_time_mode',
        'end_time_mode',
        'duration_calculation_mode',
        'late_tolerance_minutes',
        'show_scores',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'created_by' => 'integer',
            'subject_id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'question_package_id' => 'integer',
            'makeup_of_schedule_id' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
            'late_tolerance_minutes' => 'integer',
            'show_scores' => 'boolean',
        ];
    }

    public function makeupOfSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'makeup_of_schedule_id');
    }

    public function questionPackage(): BelongsTo
    {
        return $this->belongsTo(QuestionPackage::class, 'question_package_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'created_by');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'makeup_of_schedule_id');
    }

    public function examClasses(): HasMany
    {
        return $this->hasMany(ExamClass::class, 'exam_schedule_id');
    }

    public function examQuestionItems(): HasMany
    {
        return $this->hasMany(ExamQuestionItem::class, 'exam_schedule_id');
    }

    public function examRoomSessions(): HasMany
    {
        return $this->hasMany(ExamRoomSession::class, 'exam_schedule_id');
    }

    public function examRoomStudents(): HasMany
    {
        return $this->hasMany(ExamRoomStudent::class, 'exam_schedule_id');
    }

    public function makeupExamCandidatesByMakeupExamScheduleId(): HasMany
    {
        return $this->hasMany(MakeupExamCandidate::class, 'makeup_exam_schedule_id');
    }

    public function makeupExamCandidatesByParentExamScheduleId(): HasMany
    {
        return $this->hasMany(MakeupExamCandidate::class, 'parent_exam_schedule_id');
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'exam_schedule_id');
    }
}
