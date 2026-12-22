<?php

namespace App\Models\Internships;

use App\Models\Core\Person;
use App\Models\Core\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipMentor extends Model
{
    protected $table = 'pkl_mentors';

    protected $fillable = [
        'person_id',
        'user_id',
        'teacher_profile_id',
        'pkl_place_id',
        'mentor_type',
        'employee_number',
        'position',
        'phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'person_id' => 'integer',
            'user_id' => 'integer',
            'teacher_profile_id' => 'integer',
            'pkl_place_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function pklPlace(): BelongsTo
    {
        return $this->belongsTo(InternshipPlace::class, 'pkl_place_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function pklPlacementsByIndustryMentorId(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'industry_mentor_id');
    }

    public function pklPlacementsBySchoolMentorId(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'school_mentor_id');
    }

    public function pklJournalEntries(): HasMany
    {
        return $this->hasMany(InternshipJournalEntry::class, 'reviewed_by_mentor_id');
    }

    public function pklJournalReviews(): HasMany
    {
        return $this->hasMany(InternshipJournalReview::class, 'pkl_mentor_id');
    }

    public function pklGrades(): HasMany
    {
        return $this->hasMany(InternshipGrade::class, 'pkl_mentor_id');
    }
}
