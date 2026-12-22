<?php

namespace App\Models\Internships;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternshipGrade extends Model
{
    protected $table = 'pkl_grades';

    protected $fillable = [
        'pkl_placement_id',
        'pkl_mentor_id',
        'score',
        'feedback',
        'status',
        'graded_on',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'pkl_placement_id' => 'integer',
            'pkl_mentor_id' => 'integer',
            'score' => 'decimal:2',
            'graded_on' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function pklMentor(): BelongsTo
    {
        return $this->belongsTo(InternshipMentor::class, 'pkl_mentor_id');
    }

    public function pklPlacement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'pkl_placement_id');
    }
}
