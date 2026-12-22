<?php

namespace App\Models\Core;

use App\Models\Academics\AcademicDutyReplacement;
use App\Models\Academics\AcademicDutyRoster;
use App\Models\Academics\AcademicSchedule;
use App\Models\Academics\AcademicStudentAttendanceRecord;
use App\Models\Academics\AcademicTeacherAttendanceRecord;
use App\Models\Academics\AcademicTeachingJournal;
use App\Models\Exams\ExamProctor;
use App\Models\Exams\ExamSchedule;
use App\Models\Exams\Question;
use App\Models\Exams\QuestionPackage;
use App\Models\Exams\TeacherRoomMonitoringPermission;
use App\Models\Internships\InternshipMentor;
use App\Models\StudentAffairs\CounselingSession;
use App\Models\StudentAffairs\ExtracurricularActivity;
use App\Models\StudentAffairs\StudentAssignment;
use App\Models\StudentAffairs\StudentAssignmentSubmission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TeacherProfile extends Model
{
    protected $table = 'teacher_profiles';

    protected $fillable = [
        'person_id',
        'employee_number',
        'teacher_registration_number',
        'employment_status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'person_id' => 'integer',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function homeroomAssignments(): HasMany
    {
        return $this->hasMany(HomeroomAssignment::class, 'teacher_profile_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'teacher_profile_id');
    }

    public function counselingSessions(): HasMany
    {
        return $this->hasMany(CounselingSession::class, 'counselor_teacher_profile_id');
    }

    public function extracurricularActivities(): HasMany
    {
        return $this->hasMany(ExtracurricularActivity::class, 'advisor_teacher_profile_id');
    }

    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentAssignment::class, 'teacher_profile_id');
    }

    public function studentAssignmentSubmissions(): HasMany
    {
        return $this->hasMany(StudentAssignmentSubmission::class, 'graded_by_teacher_profile_id');
    }

    public function pklMentor(): HasOne
    {
        return $this->hasOne(InternshipMentor::class, 'teacher_profile_id');
    }

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'teacher_profile_id');
    }

    public function academicTeacherAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicTeacherAttendanceRecord::class, 'teacher_profile_id');
    }

    public function academicStudentAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicStudentAttendanceRecord::class, 'teacher_profile_id');
    }

    public function academicTeachingJournals(): HasMany
    {
        return $this->hasMany(AcademicTeachingJournal::class, 'teacher_profile_id');
    }

    public function academicDutyRosters(): HasMany
    {
        return $this->hasMany(AcademicDutyRoster::class, 'teacher_profile_id');
    }

    public function academicDutyReplacementsByOriginalTeacherProfileId(): HasMany
    {
        return $this->hasMany(AcademicDutyReplacement::class, 'original_teacher_profile_id');
    }

    public function academicDutyReplacementsByTeacherProfileId(): HasMany
    {
        return $this->hasMany(AcademicDutyReplacement::class, 'teacher_profile_id');
    }

    public function questionPackages(): HasMany
    {
        return $this->hasMany(QuestionPackage::class, 'teacher_profile_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'created_by');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'created_by');
    }

    public function teacherRoomMonitoringPermissions(): HasMany
    {
        return $this->hasMany(TeacherRoomMonitoringPermission::class, 'teacher_profile_id');
    }

    public function examProctors(): HasMany
    {
        return $this->hasMany(ExamProctor::class, 'teacher_profile_id');
    }
}
