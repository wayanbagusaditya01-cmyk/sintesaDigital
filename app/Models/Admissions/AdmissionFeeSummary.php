<?php

namespace App\Models\Admissions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionFeeSummary extends Model
{
    protected $table = 'admission_fee_summaries';

    protected $fillable = [
        'admission_application_id',
        'tuition_discount_percent',
        'tuition_discount_duration',
        'development_fee_discount_percent',
        'development_fee_discount_duration',
        'path_discount_percent',
        'program_discount_percent',
        'period_discount_percent',
        'minimum_reenrollment_amount',
        'discount_notes',
        'reenrollment_status',
        'uniform_status',
        'is_refunded',
        'refund_amount',
        'refunded_at',
        'refund_notes',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_application_id' => 'integer',
            'tuition_discount_percent' => 'decimal:2',
            'development_fee_discount_percent' => 'decimal:2',
            'path_discount_percent' => 'decimal:2',
            'program_discount_percent' => 'decimal:2',
            'period_discount_percent' => 'decimal:2',
            'minimum_reenrollment_amount' => 'decimal:2',
            'is_refunded' => 'boolean',
            'refund_amount' => 'decimal:2',
            'refunded_at' => 'datetime',
        ];
    }

    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }
}
