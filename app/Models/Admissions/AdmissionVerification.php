<?php

namespace App\Models\Admissions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionVerification extends Model
{
    protected $table = 'admission_verifications';

    protected $fillable = [
        'admission_application_id',
        'admission_committee_member_id',
        'admission_application_document_id',
        'status',
        'notes',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_application_id' => 'integer',
            'admission_committee_member_id' => 'integer',
            'admission_application_document_id' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function admissionApplicationDocument(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplicationDocument::class, 'admission_application_document_id');
    }

    public function admissionCommitteeMember(): BelongsTo
    {
        return $this->belongsTo(AdmissionCommitteeMember::class, 'admission_committee_member_id');
    }

    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }
}
