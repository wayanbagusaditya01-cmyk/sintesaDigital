<?php

namespace App\Models\Core;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'actor_user_id',
        'module_key',
        'action',
        'subject_type',
        'subject_id',
        'before_data',
        'after_data',
        'metadata',
        'ip_address',
        'occurred_at',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'actor_user_id' => 'integer',
            'subject_id' => 'integer',
            'before_data' => 'array',
            'after_data' => 'array',
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
