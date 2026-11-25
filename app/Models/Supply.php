<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supply extends Model
{
    protected $fillable = [
        'name',
        'category',
        'unit',
        'current_balance',
        'reorder_threshold',
        'is_archived',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'current_balance' => 'integer',
            'reorder_threshold' => 'integer',
            'is_archived' => 'boolean',
        ];
    }

    public function isLowStock(): bool
    {
        return $this->current_balance <= $this->reorder_threshold;
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SupplyTransaction::class)->orderByDesc('transaction_date')->orderByDesc('id');
    }
}
