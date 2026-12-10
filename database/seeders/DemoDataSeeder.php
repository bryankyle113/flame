<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\Supply;
use App\Models\SupplyTransaction;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Realistic sample records for demos and QA. Every lookup is idempotent so
 * this seeder can run on every boot without creating duplicates.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
        $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();

        $officer = User::where('role_id', $officerRole->id)->orderBy('id')->first();

        if (! $officer) {
            $officerPerson = Personnel::firstOrCreate(
                ['badge_number' => 'GFR-001'],
                [
                    'full_name' => 'Brigade Duty Officer',
                    'rank_or_position' => 'Duty Officer',
                    'availability_status' => 'available',
                    'is_active' => true,
                ]
            );

            $officer = User::firstOrCreate(
                ['username' => 'officer'],
                [
                    'personnel_id' => $officerPerson->id,
                    'role_id' => $officerRole->id,
                    'password' => Hash::make('Officer@1234'),
                    'account_status' => User::STATUS_ACTIVE,
                ]
            );
        }

        $demoPerson = Personnel::firstOrCreate(
            ['badge_number' => (string) config('flame.demo_personnel.badge_number')],
            [
                'full_name' => (string) config('flame.demo_personnel.name'),
                'rank_or_position' => 'Fire & Rescue Volunteer',
                'availability_status' => 'available',
                'is_active' => true,
            ]
        );

        $demoUser = User::firstOrCreate(
            ['username' => (string) config('flame.demo_personnel.username')],
            [
                'personnel_id' => $demoPerson->id,
                'role_id' => $personnelRole->id,
                'password' => Hash::make((string) config('flame.demo_personnel.password')),
                'account_status' => User::STATUS_ACTIVE,
            ]
        );

        $assignments = [
            [$demoPerson, 'Duty Crew — Station 1', 'Mon / Wed / Fri, 18:00–22:00', today()->subDays(30), 'weekly duty crew.'],
        ];

        foreach ($assignments as [$person, $title, $shift, $assignedAt, $notes]) {
            Assignment::firstOrCreate(
                ['personnel_id' => $person->id, 'title' => $title],
                [
                    'shift_or_schedule' => $shift,
                    'assigned_at' => $assignedAt,
                    'notes' => $notes,
                    'recorded_by' => $officer->id,
                ]
            );
        }

        $equipment = [
            ['GFR-EQ-001', 'SCBA Set #1', 'Breathing Apparatus', 'SCBA-2024-001', 'good', 'available', 90, today()->addDays(20), 'Ready for service; cylinder and harness checked.'],
            ['GFR-EQ-004', 'Fire Hose 1.5" (30 m)', 'Hoses & Nozzles', 'HOSE-15-030', 'needs_repair', 'unavailable', 180, today()->subDays(2), 'Coupling leaks under pressure; held out of service.'],
        ];

        $equipmentModels = [];

        foreach ($equipment as [$code, $name, $category, $serial, $condition, $availability, $interval, $due, $notes]) {
            $equipmentModels[$code] = Equipment::firstOrCreate(
                ['asset_code' => $code],
                [
                    'name' => $name,
                    'category' => $category,
                    'serial_number' => $serial,
                    'condition_status' => $condition,
                    'availability_status' => $availability,
                    'inspection_interval_days' => $interval,
                    'next_inspection_due' => $due,
                    'is_archived' => false,
                    'notes' => $notes,
                ]
            );
        }

        $vehicles = [
            ['GFR-V-01', 'Fire Truck 1', 'ABC-1234', 'Fire Truck', 'good', 'available', 90, today()->addDays(15), '1,000-gallon pump; ready for service.'],
        ];

        $vehicleModels = [];

        foreach ($vehicles as [$code, $name, $plate, $type, $condition, $availability, $interval, $due, $notes]) {
            $vehicleModels[$code] = Vehicle::firstOrCreate(
                ['unit_code' => $code],
                [
                    'name' => $name,
                    'plate_number' => $plate,
                    'vehicle_type' => $type,
                    'condition_status' => $condition,
                    'availability_status' => $availability,
                    'inspection_interval_days' => $interval,
                    'next_inspection_due' => $due,
                    'notes' => $notes,
                ]
            );
        }

        $supplies = [
            ['Medical Gauze Rolls', 'Medical', 'box', 4, 10, 'Reorder needed before the next medical drill.'],
        ];

        $supplyModels = [];

        foreach ($supplies as [$name, $category, $unit, $balance, $threshold, $notes]) {
            $supplyModels[$name] = Supply::firstOrCreate(
                ['name' => $name],
                [
                    'category' => $category,
                    'unit' => $unit,
                    'current_balance' => $balance,
                    'reorder_threshold' => $threshold,
                    'notes' => $notes,
                ]
            );
        }

        $transactions = [
            ['Medical Gauze Rolls', SupplyTransaction::TYPE_IN, 20, today()->subDays(12), 'opening stock'],
            ['Medical Gauze Rolls', SupplyTransaction::TYPE_OUT, 16, today()->subDays(2), 'used during drill'],
        ];

        foreach ($transactions as [$supplyName, $type, $quantity, $date, $remarks]) {
            SupplyTransaction::firstOrCreate(
                ['supply_id' => $supplyModels[$supplyName]->id, 'reference_or_remarks' => $remarks],
                [
                    'transaction_type' => $type,
                    'quantity' => $quantity,
                    'transaction_date' => $date,
                    'recorded_by' => $officer->id,
                ]
            );
        }

        $inspections = [
            [
                'equipment_id' => $equipmentModels['GFR-EQ-001']->id,
                'scheduled_date' => today()->subDays(20),
                'inspection_date' => today()->subDays(20),
                'result' => 'passed',
            ],
            [
                'equipment_id' => $equipmentModels['GFR-EQ-004']->id,
                'scheduled_date' => today()->subDays(15),
                'inspection_date' => today()->subDays(15),
                'result' => 'needs_attention',
                'remarks' => 'Coupling leaks during pressure test; corrective work required.',
            ],
            [
                'vehicle_id' => $vehicleModels['GFR-V-01']->id,
                'scheduled_date' => today()->addDays(5),
            ],
        ];

        foreach ($inspections as $inspection) {
            Inspection::firstOrCreate(
                [
                    'equipment_id' => $inspection['equipment_id'] ?? null,
                    'vehicle_id' => $inspection['vehicle_id'] ?? null,
                    'recorded_by' => $officer->id,
                ],
                $inspection + ['recorded_by' => $officer->id]
            );
        }

        $reports = [
            [
                'title' => 'Fire hose coupling leaks under pressure',
                'equipment_id' => $equipmentModels['GFR-EQ-004']->id,
                'description' => 'During the pressure test the 1.5-inch hose coupling leaked at the joint. The hose is currently marked unavailable.',
                'severity' => 'high',
                'report_status' => IssueReport::STATUS_SUBMITTED,
                'submitted_by' => $demoUser->id,
                'submitted_at' => now()->subDay(),
            ],
        ];

        $reportModels = [];

        foreach ($reports as $data) {
            $report = IssueReport::firstOrCreate(
                [
                    'title' => $data['title'],
                    'submitted_by' => $demoUser->id,
                    'equipment_id' => $data['equipment_id'] ?? null,
                    'vehicle_id' => $data['vehicle_id'] ?? null,
                ],
                $data
            );

            $reportModels[$data['title']] = $report;
        }

        $maintenance = [
            [
                'work_details' => 'Replacing the leaking 1.5-inch hose coupling reported by the duty crew.',
                'equipment_id' => $equipmentModels['GFR-EQ-004']->id,
                'issue_report_id' => $reportModels['Fire hose coupling leaks under pressure']->id,
                'maintenance_type' => 'corrective',
                'scheduled_date' => today()->addDay(),
                'status' => 'pending',
            ],
        ];

        foreach ($maintenance as $record) {
            MaintenanceRecord::firstOrCreate(
                [
                    'work_details' => $record['work_details'],
                    'equipment_id' => $record['equipment_id'] ?? null,
                    'vehicle_id' => $record['vehicle_id'] ?? null,
                ],
                $record + ['recorded_by' => $officer->id]
            );
        }

        $activity = [
            ['inspection.recorded', 'Recorded inspection result for GFR-EQ-001 (passed).', 6],
        ];

        foreach ($activity as [$action, $description, $daysAgo]) {
            ActivityLog::firstOrCreate(
                ['description' => $description],
                [
                    'user_id' => $officer->id,
                    'action' => $action,
                    'created_at' => now()->subDays($daysAgo),
                ]
            );
        }
    }
}
