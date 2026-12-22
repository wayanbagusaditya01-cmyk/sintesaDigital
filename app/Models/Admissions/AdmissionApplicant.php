<?php

namespace App\Models\Admissions;

use App\Models\Core\Person;
use App\Models\Core\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionApplicant extends Model
{
    protected $table = 'admission_applicants';

    protected $fillable = [
        'person_id',
        'user_id',
        'student_profile_id',
        'previous_school_name',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'person_id' => 'integer',
            'user_id' => 'integer',
            'student_profile_id' => 'integer',
        ];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function admissionApplications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class, 'admission_applicant_id');
    }
}
