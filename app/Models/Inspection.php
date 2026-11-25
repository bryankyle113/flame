<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inspection extends Model
{
    public const RESULTS = [
        'passed' => 'Passed',
        'needs_attention' => 'Needs Attention',
        'failed' => 'Failed',
    ];

    protected $fillable = [
        'equipment_id',
        'vehicle_id',
        'scheduled_date',
        'inspection_date',
        'result',
        'remarks',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'inspection_date' => 'date',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isCompleted(): bool
    {
        return $this->inspection_date !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->isCompleted() && $this->scheduled_date->lt(today());
    }

    public function assetLabel(): string
    {
        if ($this->equipment) {
            return "[Equipment] {$this->equipment->asset_code} — {$this->equipment->name}";
        }
        if ($this->vehicle) {
            return "[Vehicle] {$this->vehicle->unit_code} — {$this->vehicle->name}";
        }

        return 'Unknown Asset';
    }
}
