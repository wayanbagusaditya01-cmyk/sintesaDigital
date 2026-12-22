<?php

namespace App\Models\Admissions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionCycle extends Model
{
    protected $table = 'admission_cycles';

    protected $fillable = [
        'name',
        'opens_on',
        'closes_on',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'opens_on' => 'date',
            'closes_on' => 'date',
        ];
    }

    public function admissionPeriods(): HasMany
    {
        return $this->hasMany(AdmissionPeriod::class, 'admission_cycle_id');
    }

    public function admissionPrograms(): HasMany
    {
        return $this->hasMany(AdmissionProgram::class, 'admission_cycle_id');
    }

    public function admissionApplications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class, 'admission_cycle_id');
    }

    public function admissionCommitteeMembers(): HasMany
    {
        return $this->hasMany(AdmissionCommitteeMember::class, 'admission_cycle_id');
    }
}
