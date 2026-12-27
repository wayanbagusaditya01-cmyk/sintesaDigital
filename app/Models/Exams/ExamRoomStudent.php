<?php

namespace App\Models\Exams;

use App\Models\Core\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamRoomStudent extends Model
{
    protected $table = 'exam_room_students';

    protected $fillable = [
        'exam_schedule_id',
        'exam_room_session_id',
        'student_enrollment_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_schedule_id' => 'integer',
            'exam_room_session_id' => 'integer',
            'student_enrollment_id' => 'integer',
        ];
    }

    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }
}
