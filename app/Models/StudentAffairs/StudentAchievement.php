<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\FileAsset;
use App\Models\Core\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAchievement extends Model
{
    protected $table = 'student_achievements';

    protected $fillable = [
        'student_profile_id',
        'student_enrollment_id',
        'name',
        'level',
        'category',
        'points',
        'achieved_on',
        'certificate_file_asset_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'points' => 'integer',
            'achieved_on' => 'date',
            'certificate_file_asset_id' => 'integer',
        ];
    }

    public function certificateFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'certificate_file_asset_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }
}
