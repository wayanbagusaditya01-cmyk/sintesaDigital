<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolModule extends Model
{
    protected $table = 'school_modules';

    protected $fillable = [
        'module_id',
        'is_enabled',
        'settings',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'module_id' => 'integer',
            'is_enabled' => 'boolean',
            'settings' => 'array',
            'activated_at' => 'datetime',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }
}
