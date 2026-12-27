<?php

namespace App\Models\Exams;

use App\Models\Core\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamProctor extends Model
{
    protected $table = 'exam_proctors';

    protected $fillable = [
        'exam_room_session_id',
        'teacher_profile_id',
        'assigned_by',
        'status',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_room_session_id' => 'integer',
            'teacher_profile_id' => 'integer',
            'assigned_by' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    public function examRoomSession(): BelongsTo
    {
        return $this->belongsTo(ExamRoomSession::class, 'exam_room_session_id');
    }
}
