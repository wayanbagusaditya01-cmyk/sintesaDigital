<?php

namespace App\Models\Admissions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionPaymentItem extends Model
{
    protected $table = 'admission_payment_items';

    protected $fillable = [
        'admission_payment_id',
        'category',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_payment_id' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function admissionPayment(): BelongsTo
    {
        return $this->belongsTo(AdmissionPayment::class, 'admission_payment_id');
    }
}
