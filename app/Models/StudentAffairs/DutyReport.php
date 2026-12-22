<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\SchoolClass;
use App\Models\Core\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DutyReport extends Model
{
    protected $table = 'duty_reports';

    protected $fillable = [
        'class_id',
        'student_profile_id',
        'recorded_by_user_id',
        'day_name',
        'reported_on',
        'status',
        'checklist',
        'evidence_file_asset_id',
        'notes',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'class_id' => 'integer',
            'student_profile_id' => 'integer',
            'recorded_by_user_id' => 'integer',
            'reported_on' => 'date',
            'checklist' => 'array',
            'evidence_file_asset_id' => 'integer',
            'is_read' => 'boolean',
        ];
    }

    public function evidenceFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'evidence_file_asset_id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
