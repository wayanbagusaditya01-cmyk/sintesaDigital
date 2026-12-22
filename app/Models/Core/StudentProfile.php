<?php

namespace App\Models\Core;

use App\Models\Academics\AcademicStudentAttendanceRecord;
use App\Models\Admissions\AdmissionApplicant;
use App\Models\Exams\ExamCard;
use App\Models\Internships\InternshipPlacement;
use App\Models\StudentAffairs\CounselingSession;
use App\Models\StudentAffairs\DutyReport;
use App\Models\StudentAffairs\ExtracurricularMembership;
use App\Models\StudentAffairs\StudentAchievement;
use App\Models\StudentAffairs\StudentAssignmentSubmission;
use App\Models\StudentAffairs\StudentAttendanceRecord;
use App\Models\StudentAffairs\StudentLeaveRequest;
use App\Models\StudentAffairs\StudentViolation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StudentProfile extends Model
{
    protected $table = 'student_profiles';

    protected $fillable = [
        'person_id',
        'student_number',
        'national_student_number',
        'admission_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'person_id' => 'integer',
            'admission_date' => 'date',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function studentGuardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class, 'student_profile_id');
    }

    public function studentEnrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'student_profile_id');
    }

    public function admissionApplicant(): HasOne
    {
        return $this->hasOne(AdmissionApplicant::class, 'student_profile_id');
    }

    public function studentAttendanceRecords(): HasMany
    {
        return $this->hasMany(StudentAttendanceRecord::class, 'student_profile_id');
    }

    public function studentLeaveRequests(): HasMany
    {
        return $this->hasMany(StudentLeaveRequest::class, 'student_profile_id');
    }

    public function studentViolations(): HasMany
    {
        return $this->hasMany(StudentViolation::class, 'student_profile_id');
    }

    public function counselingSessions(): HasMany
    {
        return $this->hasMany(CounselingSession::class, 'student_profile_id');
    }

    public function extracurricularMemberships(): HasMany
    {
        return $this->hasMany(ExtracurricularMembership::class, 'student_profile_id');
    }

    public function studentAchievements(): HasMany
    {
        return $this->hasMany(StudentAchievement::class, 'student_profile_id');
    }

    public function dutyReports(): HasMany
    {
        return $this->hasMany(DutyReport::class, 'student_profile_id');
    }

    public function studentAssignmentSubmissions(): HasMany
    {
        return $this->hasMany(StudentAssignmentSubmission::class, 'student_profile_id');
    }

    public function pklPlacements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'student_profile_id');
    }

    public function academicStudentAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicStudentAttendanceRecord::class, 'student_profile_id');
    }

    public function examCard(): HasOne
    {
        return $this->hasOne(ExamCard::class, 'student_profile_id');
    }
}
