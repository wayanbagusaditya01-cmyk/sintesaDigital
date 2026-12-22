<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentViolation extends Model
{
    protected $table = 'student_violations';

    protected $fillable = [
        'student_profile_id',
        'student_enrollment_id',
        'violation_type_id',
        'reported_by_user_id',
        'handled_by_user_id',
        'occurred_on',
        'description',
        'follow_up',
        'handling_status',
        'points_before',
        'points_deducted',
        'points_after',
        'evidence_file_asset_id',
        'student_response',
        'response_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'violation_type_id' => 'integer',
            'reported_by_user_id' => 'integer',
            'handled_by_user_id' => 'integer',
            'occurred_on' => 'date',
            'points_before' => 'integer',
            'points_deducted' => 'integer',
            'points_after' => 'integer',
            'evidence_file_asset_id' => 'integer',
            'response_completed_at' => 'datetime',
        ];
    }

    public function evidenceFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'evidence_file_asset_id');
    }

    public function handledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }

    public function reportedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function violationType(): BelongsTo
    {
        return $this->belongsTo(ViolationType::class, 'violation_type_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }
}
