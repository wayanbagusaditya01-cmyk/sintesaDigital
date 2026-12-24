<?php

namespace App\Models\Admissions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AdmissionApplication extends Model
{
    protected $table = 'admission_applications';

    protected $fillable = [
        'admission_applicant_id',
        'admission_cycle_id',
        'admission_period_id',
        'admission_program_id',
        'admission_path_id',
        'registration_number',
        'sub_path_code',
        'sub_path_name',
        'voucher_type',
        'voucher_code',
        'timely_enrollment_agreement',
        'applied_on',
        'status',
        'applicant_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_applicant_id' => 'integer',
            'admission_cycle_id' => 'integer',
            'admission_period_id' => 'integer',
            'admission_program_id' => 'integer',
            'admission_path_id' => 'integer',
            'timely_enrollment_agreement' => 'boolean',
            'applied_on' => 'date',
            'applicant_snapshot' => 'array',
        ];
    }

    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class, 'admission_path_id');
    }

    public function admissionProgram(): BelongsTo
    {
        return $this->belongsTo(AdmissionProgram::class, 'admission_program_id');
    }

    public function admissionCycle(): BelongsTo
    {
        return $this->belongsTo(AdmissionCycle::class, 'admission_cycle_id');
    }

    public function admissionApplicant(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplicant::class, 'admission_applicant_id');
    }

    public function admissionApplicationGuardians(): HasMany
    {
        return $this->hasMany(AdmissionApplicationGuardian::class, 'admission_application_id');
    }

    public function admissionApplicationDocuments(): HasMany
    {
        return $this->hasMany(AdmissionApplicationDocument::class, 'admission_application_id');
    }

    public function admissionVerifications(): HasMany
    {
        return $this->hasMany(AdmissionVerification::class, 'admission_application_id');
    }

    public function admissionFeeSummary(): HasOne
    {
        return $this->hasOne(AdmissionFeeSummary::class, 'admission_application_id');
    }

    public function admissionPayments(): HasMany
    {
        return $this->hasMany(AdmissionPayment::class, 'admission_application_id');
    }
}
