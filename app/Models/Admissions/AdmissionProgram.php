<?php

namespace App\Models\Admissions;

use App\Models\Core\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionProgram extends Model
{
    protected $table = 'admission_programs';

    protected $fillable = [
        'admission_cycle_id',
        'department_id',
        'quota',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_cycle_id' => 'integer',
            'department_id' => 'integer',
            'quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function admissionCycle(): BelongsTo
    {
        return $this->belongsTo(AdmissionCycle::class, 'admission_cycle_id');
    }
}
