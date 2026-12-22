<?php

namespace App\Models\Core;

use App\Models\Admissions\AdmissionApplicationGuardian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guardian extends Model
{
    protected $table = 'guardians';

    protected $fillable = [
        'person_id',
        'occupation',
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

    public function studentGuardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class, 'guardian_id');
    }

    public function admissionApplicationGuardians(): HasMany
    {
        return $this->hasMany(AdmissionApplicationGuardian::class, 'guardian_id');
    }
}
