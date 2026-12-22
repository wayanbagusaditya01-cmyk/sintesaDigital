<?php

namespace App\Models\Exams;

use App\Models\Core\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExamAttempt extends Model
{
    protected $table = 'exam_attempts';

    protected $fillable = [
        'exam_schedule_id',
        'student_enrollment_id',
        'status',
        'started_at',
        'submitted_at',
        'deadline_at',
        'final_score',
        'focus_violation_count',
        'focus_violation_cycle_count',
        'access_recovery_count',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_schedule_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'deadline_at' => 'datetime',
            'final_score' => 'decimal:2',
            'focus_violation_count' => 'integer',
            'focus_violation_cycle_count' => 'integer',
            'access_recovery_count' => 'integer',
        ];
    }

    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }

    public function examAttemptQuestions(): HasMany
    {
        return $this->hasMany(ExamAttemptQuestion::class, 'exam_attempt_id');
    }

    public function examViolations(): HasMany
    {
        return $this->hasMany(ExamViolation::class, 'exam_attempt_id');
    }

    public function examAccessRequest(): HasOne
    {
        return $this->hasOne(ExamAccessRequest::class, 'exam_attempt_id');
    }
}
