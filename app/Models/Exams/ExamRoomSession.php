<?php

namespace App\Models\Exams;

use App\Models\Core\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamRoomSession extends Model
{
    protected $table = 'exam_room_sessions';

    protected $fillable = [
        'exam_schedule_id',
        'room_id',
        'status',
        'opened_by',
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_schedule_id' => 'integer',
            'room_id' => 'integer',
            'opened_by' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }

    public function examProctors(): HasMany
    {
        return $this->hasMany(ExamProctor::class, 'exam_room_session_id');
    }
}
