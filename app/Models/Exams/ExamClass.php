<?php

namespace App\Models\Exams;

use App\Models\Core\SchoolClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamClass extends Model
{
    protected $table = 'exam_classes';

    protected $fillable = [
        'exam_schedule_id',
        'class_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'exam_schedule_id' => 'integer',
            'class_id' => 'integer',
        ];
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }
}
