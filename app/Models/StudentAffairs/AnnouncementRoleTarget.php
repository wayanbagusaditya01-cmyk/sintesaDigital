<?php

namespace App\Models\StudentAffairs;

use App\Models\Core\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncementRoleTarget extends Model
{
    protected $table = 'announcement_role_targets';

    protected $fillable = [
        'announcement_id',
        'role_id',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'announcement_id' => 'integer',
            'role_id' => 'integer',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class, 'announcement_id');
    }
}
