<?php

namespace App\Models\Admissions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionPeriod extends Model
{
    protected $table = 'admission_periods';

    protected $fillable = [
        'admission_cycle_id',
        'name',
        'opens_on',
        'closes_on',
        'discount_description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_cycle_id' => 'integer',
            'opens_on' => 'date',
            'closes_on' => 'date',
        ];
    }

    public function admissionCycle(): BelongsTo
    {
        return $this->belongsTo(AdmissionCycle::class, 'admission_cycle_id');
    }
}
