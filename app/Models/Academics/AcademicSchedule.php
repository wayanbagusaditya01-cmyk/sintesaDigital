<?php

namespace App\Models\Academics;

use App\Models\Core\AcademicYear;
use App\Models\Core\Room;
use App\Models\Core\SchoolClass;
use App\Models\Core\Semester;
use App\Models\Core\Subject;
use App\Models\Core\TeacherProfile;
use App\Models\Core\TeachingAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSchedule extends Model
{
    protected $table = 'academic_schedules';

    protected $fillable = [
        'academic_year_id',
        'semester_id',
        'teaching_assignment_id',
        'class_id',
        'subject_id',
        'teacher_profile_id',
        'day_of_week',
        'lesson_period',
        'time_label',
        'starts_at',
        'ends_at',
        'room_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'teaching_assignment_id' => 'integer',
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'teacher_profile_id' => 'integer',
            'day_of_week' => 'integer',
            'lesson_period' => 'integer',
            'room_id' => 'integer',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function academicStudentAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicStudentAttendanceRecord::class, 'academic_schedule_id');
    }

    public function academicTeachingJournals(): HasMany
    {
        return $this->hasMany(AcademicTeachingJournal::class, 'academic_schedule_id');
    }
}
