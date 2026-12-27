<?php

namespace App\Models\Internships;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternshipJournalReview extends Model
{
    protected $table = 'pkl_journal_reviews';

    protected $fillable = [
        'pkl_journal_entry_id',
        'pkl_mentor_id',
        'reviewed_by_user_id',
        'status',
        'notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'pkl_journal_entry_id' => 'integer',
            'pkl_mentor_id' => 'integer',
            'reviewed_by_user_id' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function pklMentor(): BelongsTo
    {
        return $this->belongsTo(InternshipMentor::class, 'pkl_mentor_id');
    }

    public function pklJournalEntry(): BelongsTo
    {
        return $this->belongsTo(InternshipJournalEntry::class, 'pkl_journal_entry_id');
    }
}
