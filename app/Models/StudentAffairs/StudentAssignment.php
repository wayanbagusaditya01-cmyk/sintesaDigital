<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\SchoolClass;
use App\Models\Core\Subject;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentAssignment extends Model
{
    protected $table = 'student_assignments';

    protected $fillable = [
        'teacher_profile_id',
        'subject_id',
        'class_id',
        'title',
        'description',
        'deadline_at',
        'assignment_nature',
        'submission_type',
        'location',
        'attachment_file_asset_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'teacher_profile_id' => 'integer',
            'subject_id' => 'integer',
            'class_id' => 'integer',
            'deadline_at' => 'datetime',
            'attachment_file_asset_id' => 'integer',
        ];
    }

    public function attachmentFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'attachment_file_asset_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    public function studentAssignmentSubmissions(): HasMany
    {
        return $this->hasMany(StudentAssignmentSubmission::class, 'student_assignment_id');
    }
}
