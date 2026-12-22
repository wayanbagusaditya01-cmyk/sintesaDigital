<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Module extends Model
{
    protected $table = 'modules';

    protected $fillable = [
        'module_key',
        'name',
        'description',
        'is_core',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'is_core' => 'boolean',
        ];
    }

    public function schoolModule(): HasOne
    {
        return $this->hasOne(SchoolModule::class, 'module_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'module_id');
    }
}
