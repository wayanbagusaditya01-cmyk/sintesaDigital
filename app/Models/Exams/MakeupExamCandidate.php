<?php

namespace App\Models\Exams;

use App\Models\Core\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MakeupExamCandidate extends Model
{
    protected $table = 'makeup_exam_candidates';

    protected $fillable = [
        'parent_exam_schedule_id',
        'makeup_exam_schedule_id',
        'student_enrollment_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'parent_exam_schedule_id' => 'integer',
            'makeup_exam_schedule_id' => 'integer',
            'student_enrollment_id' => 'integer',
        ];
    }

    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function makeupExamSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'makeup_exam_schedule_id');
    }

    public function parentExamSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'parent_exam_schedule_id');
    }
}
