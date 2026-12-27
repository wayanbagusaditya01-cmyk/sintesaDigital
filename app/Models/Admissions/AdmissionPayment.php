<?php

namespace App\Models\Admissions;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionPayment extends Model
{
    protected $table = 'admission_payments';

    protected $fillable = [
        'admission_application_id',
        'receipt_number',
        'transaction_type',
        'total_amount',
        'payment_method',
        'paid_on',
        'notes',
        'received_by_user_id',
        'receiver_name_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_application_id' => 'integer',
            'total_amount' => 'decimal:2',
            'paid_on' => 'date',
            'received_by_user_id' => 'integer',
        ];
    }

    public function receivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function admissionPaymentItems(): HasMany
    {
        return $this->hasMany(AdmissionPaymentItem::class, 'admission_payment_id');
    }
}
