<?php

namespace App\Models\Academics;

use App\Models\Core\AcademicYear;
use App\Models\Core\Semester;
use App\Models\Core\StudentProfile;
use App\Models\Core\Subject;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicStudentAttendanceRecord extends Model
{
    protected $table = 'academic_student_attendance_records';

    protected $fillable = [
        'student_profile_id',
        'student_enrollment_id',
        'academic_schedule_id',
        'subject_id',
        'teacher_profile_id',
        'academic_year_id',
        'semester_id',
        'recorded_on',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'academic_schedule_id' => 'integer',
            'subject_id' => 'integer',
            'teacher_profile_id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'recorded_on' => 'date',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function academicSchedule(): BelongsTo
    {
        return $this->belongsTo(AcademicSchedule::class, 'academic_schedule_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }
}
