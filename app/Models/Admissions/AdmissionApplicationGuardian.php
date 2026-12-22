<?php

namespace App\Models\Admissions;

use App\Models\Core\Guardian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionApplicationGuardian extends Model
{
    protected $table = 'admission_application_guardians';

    protected $fillable = [
        'admission_application_id',
        'guardian_id',
        'relationship',
        'name_snapshot',
        'phone_snapshot',
        'occupation_snapshot',
        'address_snapshot',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_application_id' => 'integer',
            'guardian_id' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }
}
