<?php

namespace App\Models\Core;

use App\Models\Admissions\AdmissionApplicant;
use App\Models\Internships\InternshipMentor;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Person extends Model
{
    protected $table = 'people';

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'date_of_birth',
        'national_identity_number',
        'place_of_birth',
        'religion',
        'gender',
        'phone',
        'email',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'date_of_birth' => 'date',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'person_id');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'person_id');
    }

    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class, 'person_id');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class, 'person_id');
    }

    public function adminProfile(): HasOne
    {
        return $this->hasOne(AdminProfile::class, 'person_id');
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class, 'person_id');
    }

    public function admissionApplicant(): HasOne
    {
        return $this->hasOne(AdmissionApplicant::class, 'person_id');
    }

    public function pklMentors(): HasMany
    {
        return $this->hasMany(InternshipMentor::class, 'person_id');
    }
}
