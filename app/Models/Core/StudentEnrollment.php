<?php

namespace App\Models\Core;

use App\Models\Exams\ExamAttempt;
use App\Models\Exams\ExamRoomStudent;
use App\Models\Exams\MakeupExamCandidate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentEnrollment extends Model
{
    protected $table = 'student_enrollments';

    protected $fillable = [
        'student_profile_id',
        'class_id',
        'starts_on',
        'ends_on',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'class_id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function examRoomStudents(): HasMany
    {
        return $this->hasMany(ExamRoomStudent::class, 'student_enrollment_id');
    }

    public function makeupExamCandidates(): HasMany
    {
        return $this->hasMany(MakeupExamCandidate::class, 'student_enrollment_id');
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'student_enrollment_id');
    }
}
