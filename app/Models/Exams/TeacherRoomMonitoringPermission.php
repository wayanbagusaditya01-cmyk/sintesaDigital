<?php

namespace App\Models\Exams;

use App\Models\Core\Room;
use App\Models\Core\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherRoomMonitoringPermission extends Model
{
    protected $table = 'teacher_room_monitoring_permissions';

    protected $fillable = [
        'teacher_profile_id',
        'room_id',
        'granted_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'teacher_profile_id' => 'integer',
            'room_id' => 'integer',
            'granted_by' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }
}
