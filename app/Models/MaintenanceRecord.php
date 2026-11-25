<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRecord extends Model
{
    public const TYPES = [
        'preventive' => 'Preventive',
        'corrective' => 'Corrective',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'scheduled' => 'Scheduled',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'equipment_id',
        'vehicle_id',
        'issue_report_id',
        'maintenance_type',
        'scheduled_date',
        'started_at',
        'completed_at',
        'status',
        'work_details',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function issueReport(): BelongsTo
    {
        return $this->belongsTo(IssueReport::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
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
