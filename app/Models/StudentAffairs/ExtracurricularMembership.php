<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtracurricularMembership extends Model
{
    protected $table = 'extracurricular_memberships';

    protected $fillable = [
        'student_profile_id',
        'student_enrollment_id',
        'extracurricular_activity_id',
        'role',
        'joined_on',
        'left_on',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'extracurricular_activity_id' => 'integer',
            'joined_on' => 'date',
            'left_on' => 'date',
        ];
    }

    public function extracurricularActivity(): BelongsTo
    {
        return $this->belongsTo(ExtracurricularActivity::class, 'extracurricular_activity_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }
}
