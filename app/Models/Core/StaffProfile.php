<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffProfile extends Model
{
    protected $table = 'staff_profiles';

    protected $fillable = [
        'person_id',
        'staff_number',
        'employment_status',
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

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class, 'staff_profile_id');
    }
}
