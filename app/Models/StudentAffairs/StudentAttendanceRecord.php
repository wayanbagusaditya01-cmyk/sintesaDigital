<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendanceRecord extends Model
{
    protected $table = 'student_attendance_records';

    protected $fillable = [
        'student_profile_id',
        'student_enrollment_id',
        'recorded_by_user_id',
        'recorded_on',
        'check_in_at',
        'check_out_at',
        'status',
        'latitude',
        'longitude',
        'photo_file_asset_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'recorded_by_user_id' => 'integer',
            'recorded_on' => 'date',
            'latitude' => 'decimal:2',
            'longitude' => 'decimal:2',
            'photo_file_asset_id' => 'integer',
        ];
    }

    public function photoFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'photo_file_asset_id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }
}
