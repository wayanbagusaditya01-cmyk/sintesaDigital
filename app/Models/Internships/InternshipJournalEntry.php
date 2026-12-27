<?php

namespace App\Models\Internships;

use App\Models\Core\FileAsset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipJournalEntry extends Model
{
    protected $table = 'pkl_journal_entries';

    protected $fillable = [
        'pkl_placement_id',
        'activity_date',
        'title',
        'activity',
        'documentation_url',
        'documentation_file_asset_id',
        'status',
        'mentor_note',
        'reviewed_by_mentor_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'pkl_placement_id' => 'integer',
            'activity_date' => 'date',
            'documentation_file_asset_id' => 'integer',
            'reviewed_by_mentor_id' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewedByMentor(): BelongsTo
    {
        return $this->belongsTo(InternshipMentor::class, 'reviewed_by_mentor_id');
    }

    public function documentationFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'documentation_file_asset_id');
    }

    public function pklPlacement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'pkl_placement_id');
    }

    public function pklJournalReviews(): HasMany
    {
        return $this->hasMany(InternshipJournalReview::class, 'pkl_journal_entry_id');
    }
}
