<?php

namespace App\Models\Admissions;

use App\Models\Core\FileAsset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionApplicationDocument extends Model
{
    protected $table = 'admission_application_documents';

    protected $fillable = [
        'admission_application_id',
        'file_asset_id',
        'document_type',
        'status',
        'notes',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admission_application_id' => 'integer',
            'file_asset_id' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function fileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'file_asset_id');
    }

    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function admissionVerifications(): HasMany
    {
        return $this->hasMany(AdmissionVerification::class, 'admission_application_document_id');
    }
}
