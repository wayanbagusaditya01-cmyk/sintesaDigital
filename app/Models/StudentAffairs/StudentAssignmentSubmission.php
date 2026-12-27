<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\StudentProfile;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAssignmentSubmission extends Model
{
    protected $table = 'student_assignment_submissions';

    protected $fillable = [
        'student_assignment_id',
        'student_profile_id',
        'answer_file_asset_id',
        'student_notes',
        'submitted_at',
        'status',
        'score',
        'feedback',
        'graded_by_teacher_profile_id',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_assignment_id' => 'integer',
            'student_profile_id' => 'integer',
            'answer_file_asset_id' => 'integer',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'graded_by_teacher_profile_id' => 'integer',
            'graded_at' => 'datetime',
        ];
    }

    public function gradedByTeacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'graded_by_teacher_profile_id');
    }

    public function answerFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'answer_file_asset_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function studentAssignment(): BelongsTo
    {
        return $this->belongsTo(StudentAssignment::class, 'student_assignment_id');
    }
}
