<?php

namespace App\Models\Core;

use App\Models\Admissions\AdmissionApplicationDocument;
use App\Models\Internships\InternshipAttendanceRecord;
use App\Models\Internships\InternshipJournalEntry;
use App\Models\StudentAffairs\DutyReport;
use App\Models\StudentAffairs\StudentAchievement;
use App\Models\StudentAffairs\StudentAssignment;
use App\Models\StudentAffairs\StudentAssignmentSubmission;
use App\Models\StudentAffairs\StudentAttendanceRecord;
use App\Models\StudentAffairs\StudentLeaveRequest;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileAsset extends Model
{
    protected $table = 'file_assets';

    protected $fillable = [
        'original_name',
        'storage_path',
        'disk',
        'mime_type',
        'size_bytes',
        'checksum',
        'uploaded_by',
        'attachable_type',
        'attachable_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'size_bytes' => 'integer',
            'uploaded_by' => 'integer',
            'attachable_id' => 'integer',
        ];
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function admissionApplicationDocuments(): HasMany
    {
        return $this->hasMany(AdmissionApplicationDocument::class, 'file_asset_id');
    }

    public function studentAttendanceRecords(): HasMany
    {
        return $this->hasMany(StudentAttendanceRecord::class, 'photo_file_asset_id');
    }

    public function studentLeaveRequests(): HasMany
    {
        return $this->hasMany(StudentLeaveRequest::class, 'evidence_file_asset_id');
    }

    public function studentViolations(): HasMany
    {
        return $this->hasMany(StudentViolation::class, 'evidence_file_asset_id');
    }

    public function studentAchievements(): HasMany
    {
        return $this->hasMany(StudentAchievement::class, 'certificate_file_asset_id');
    }

    public function dutyReports(): HasMany
    {
        return $this->hasMany(DutyReport::class, 'evidence_file_asset_id');
    }

    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentAssignment::class, 'attachment_file_asset_id');
    }

    public function studentAssignmentSubmissions(): HasMany
    {
        return $this->hasMany(StudentAssignmentSubmission::class, 'answer_file_asset_id');
    }

    public function pklAttendanceRecords(): HasMany
    {
        return $this->hasMany(InternshipAttendanceRecord::class, 'photo_file_asset_id');
    }

    public function pklJournalEntries(): HasMany
    {
        return $this->hasMany(InternshipJournalEntry::class, 'documentation_file_asset_id');
    }
}
