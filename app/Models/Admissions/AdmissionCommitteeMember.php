<?php

namespace App\Models\Admissions;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionCommitteeMember extends Model
{
    protected $table = 'admission_committee_members';

    protected $fillable = [
        'admission_cycle_id',
        'user_id',
        'role_title',
        'assignment_area',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_cycle_id' => 'integer',
            'user_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function admissionCycle(): BelongsTo
    {
        return $this->belongsTo(AdmissionCycle::class, 'admission_cycle_id');
    }

    public function admissionVerifications(): HasMany
    {
        return $this->hasMany(AdmissionVerification::class, 'admission_committee_member_id');
    }
}
