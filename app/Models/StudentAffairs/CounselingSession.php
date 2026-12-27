<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\StudentProfile;
use App\Models\Core\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounselingSession extends Model
{
    protected $table = 'counseling_sessions';

    protected $fillable = [
        'student_profile_id',
        'student_enrollment_id',
        'counselor_user_id',
        'counselor_teacher_profile_id',
        'scheduled_at',
        'service_type',
        'discussion_topic',
        'counseling_result',
        'status',
        'is_confidential',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'counselor_user_id' => 'integer',
            'counselor_teacher_profile_id' => 'integer',
            'scheduled_at' => 'datetime',
            'is_confidential' => 'boolean',
        ];
    }

    public function counselorTeacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'counselor_teacher_profile_id');
    }

    public function counselorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counselor_user_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }
}
