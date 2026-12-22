<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ViolationType extends Model
{
    protected $table = 'violation_types';

    protected $fillable = [
        'name',
        'category',
        'points',
        'sanction',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'points' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function studentViolations(): HasMany
    {
        return $this->hasMany(StudentViolation::class, 'violation_type_id');
    }
}
