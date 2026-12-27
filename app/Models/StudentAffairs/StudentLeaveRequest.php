<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentLeaveRequest extends Model
{
    protected $table = 'student_leave_requests';

    protected $fillable = [
        'student_profile_id',
        'student_enrollment_id',
        'leave_type',
        'starts_on',
        'ends_on',
        'duration_days',
        'reason',
        'evidence_file_asset_id',
        'status',
        'reviewed_by_user_id',
        'review_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'duration_days' => 'integer',
            'evidence_file_asset_id' => 'integer',
            'reviewed_by_user_id' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function evidenceFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'evidence_file_asset_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }
}
