<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Personnel extends Model
{
    protected $table = 'personnel';

    public const AVAILABILITIES = [
        'available' => 'Available',
        'on_duty' => 'On Duty',
        'unavailable' => 'Unavailable',
    ];

    protected $fillable = [
        'full_name',
        'badge_number',
        'rank_or_position',
        'contact_number',
        'availability_status',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->orderByDesc('assigned_at');
    }
}
