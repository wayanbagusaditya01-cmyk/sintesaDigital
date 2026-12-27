<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExtracurricularActivity extends Model
{
    protected $table = 'extracurricular_activities';

    protected $fillable = [
        'name',
        'advisor_teacher_profile_id',
        'meeting_day',
        'meeting_start_at',
        'meeting_end_at',
        'location',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'advisor_teacher_profile_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function advisorTeacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'advisor_teacher_profile_id');
    }

    public function extracurricularMemberships(): HasMany
    {
        return $this->hasMany(ExtracurricularMembership::class, 'extracurricular_activity_id');
    }
}
