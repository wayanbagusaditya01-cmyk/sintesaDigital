<?php

namespace App\Models\Internships;

use App\Models\Core\FileAsset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternshipAttendanceRecord extends Model
{
    protected $table = 'pkl_attendance_records';

    protected $fillable = [
        'pkl_placement_id',
        'attendance_date',
        'status',
        'time_in',
        'time_out',
        'late_minutes',
        'early_leave_minutes',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_accuracy_meters',
        'check_in_distance_meters',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_accuracy_meters',
        'check_out_distance_meters',
        'notes',
        'photo_file_asset_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'pkl_placement_id' => 'integer',
            'attendance_date' => 'date',
            'late_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'check_in_latitude' => 'decimal:2',
            'check_in_longitude' => 'decimal:2',
            'check_in_accuracy_meters' => 'integer',
            'check_in_distance_meters' => 'integer',
            'check_out_latitude' => 'decimal:2',
            'check_out_longitude' => 'decimal:2',
            'check_out_accuracy_meters' => 'integer',
            'check_out_distance_meters' => 'integer',
            'photo_file_asset_id' => 'integer',
        ];
    }

    public function photoFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'photo_file_asset_id');
    }

    public function pklPlacement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'pkl_placement_id');
    }
}
