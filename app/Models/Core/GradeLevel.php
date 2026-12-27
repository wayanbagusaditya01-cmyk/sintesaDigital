<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeLevel extends Model
{
    protected $table = 'grade_levels';

    protected $fillable = [
        'code',
        'name',
        'education_stage',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'grade_level_id');
    }
}
