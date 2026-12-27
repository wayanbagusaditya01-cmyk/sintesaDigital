<?php

namespace App\Models\Core;

use App\Models\Academics\AcademicSchedule;
use App\Models\Exams\ExamRoomSession;
use App\Models\Exams\TeacherRoomMonitoringPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $table = 'rooms';

    protected $fillable = [
        'name',
        'code',
        'capacity',
        'room_type',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'room_id');
    }

    public function examRoomSessions(): HasMany
    {
        return $this->hasMany(ExamRoomSession::class, 'room_id');
    }

    public function teacherRoomMonitoringPermissions(): HasMany
    {
        return $this->hasMany(TeacherRoomMonitoringPermission::class, 'room_id');
    }
}
