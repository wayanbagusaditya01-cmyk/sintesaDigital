<?php

namespace App\Models\Academics;

use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicDutyReplacement extends Model
{
    protected $table = 'academic_duty_replacements';

    protected $fillable = [
        'teacher_profile_id',
        'original_teacher_profile_id',
        'replacement_date',
        'shift',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'teacher_profile_id' => 'integer',
            'original_teacher_profile_id' => 'integer',
            'replacement_date' => 'date',
        ];
    }

    public function originalTeacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'original_teacher_profile_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }
}
