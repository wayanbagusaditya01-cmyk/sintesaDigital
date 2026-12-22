<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolProfile extends Model
{
    protected $table = 'school_profile';

    protected $fillable = [
        'name',
        'npsn',
        'education_level',
        'address',
        'phone',
        'email',
        'principal_name',
        'principal_nip',
        'principal_email',
        'logo_path',
        'website',
        'is_active',
        'principal_person_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'is_active' => 'boolean',
            'principal_person_id' => 'integer',
        ];
    }

    public function principalPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'principal_person_id');
    }
}
