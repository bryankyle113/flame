<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = 'equipment';

    public const CONDITIONS = [
        'good' => 'Good',
        'needs_repair' => 'Needs Repair',
        'damaged' => 'Damaged',
    ];

    public const AVAILABILITIES = [
        'available' => 'Available',
        'unavailable' => 'Unavailable',
    ];

    protected $fillable = [
        'asset_code',
        'name',
        'category',
        'serial_number',
        'condition_status',
        'availability_status',
        'inspection_interval_days',
        'next_inspection_due',
        'is_archived',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'next_inspection_due' => 'date',
            'is_archived' => 'boolean',
        ];
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function issueReports(): HasMany
    {
        return $this->hasMany(IssueReport::class);
    }
}
