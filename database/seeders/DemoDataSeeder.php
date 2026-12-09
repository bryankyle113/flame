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

        $crew = [
            ['GFR-003', 'Maria Santos', 'Team Leader', 'on_duty', 'available'],
            ['GFR-004', 'Jose Dela Cruz', 'Rescue Technician', 'available', 'available'],
            ['GFR-005', 'Ana Reyes', 'EMT / Medic', 'on_duty', 'available'],
            ['GFR-006', 'Mark Villanueva', 'Driver / Operator', 'available', 'available'],
            ['GFR-007', 'Liza Mendoza', 'Firefighter', 'unavailable', 'unavailable'],
            ['GFR-008', 'Paolo Garcia', 'Firefighter', 'available', 'available'],
        ];

        foreach ($crew as [$badge, $name, $position, $availability, $status]) {
            Personnel::firstOrCreate(
                ['badge_number' => $badge],
                [
                    'full_name' => $name,
                    'rank_or_position' => $position,
                    'availability_status' => $availability,
                    'is_active' => $status === 'available',
                    'contact_number' => '0917-000-'.substr($badge, -3),
                ]
            );
        }

        $assignments = [
            [$demoPerson, 'Duty Crew — Station 1', 'Mon / Wed / Fri, 18:00–22:00', today()->subDays(30), 'weekly duty crew.'],
            [Personnel::where('badge_number', 'GFR-003')->first(), 'Rescue Team Lead', 'On-call rotation', today()->subDays(21), 'rescue team assignment.'],
            [Personnel::where('badge_number', 'GFR-005')->first(), 'Medical Response', 'Sat / Sun, 08:00–17:00', today()->subDays(14), 'weekend medical coverage.'],
        ];

        foreach ($assignments as [$person, $title, $shift, $assignedAt, $notes]) {
            if (! $person) {
                continue;
            }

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
            ['GFR-EQ-001', 'SCBA Set #1', 'Breathing Apparatus', 'SCBA-2024-001', 'good', 'available', 90, today()->addDays(20), 'complete cylinder and harness.'],
            ['GFR-EQ-002', 'SCBA Set #2', 'Breathing Apparatus', 'SCBA-2024-002', 'needs_repair', 'unavailable', 90, today()->subDays(5), 'harness strap frayed.'],
            ['GFR-EQ-003', 'Fire Hose 2.5" (50 m)', 'Hoses & Nozzles', 'HOSE-25-050', 'good', 'available', 180, today()->addDays(60), 'pressure-tested last quarter.'],
            ['GFR-EQ-004', 'Fire Hose 1.5" (30 m)', 'Hoses & Nozzles', 'HOSE-15-030', 'needs_repair', 'unavailable', 180, today()->subDays(2), 'coupling leaks under pressure.'],
            ['GFR-EQ-005', 'Hydraulic Rescue Tool', 'Rescue Tools', 'HRT-7781', 'good', 'available', 120, today()->addDays(10), 'includes spreader and cutter.'],
            ['GFR-EQ-006', 'Thermal Imaging Camera', 'Detection Equipment', 'TIC-5520', 'good', 'available', 365, today()->addDays(120), 'battery pack replaced.'],
            ['GFR-EQ-007', 'First Aid Kit A', 'Medical Equipment', 'FAK-001', 'good', 'available', 30, today()->addDays(14), 'restock check due.'],
            ['GFR-EQ-008', 'Portable Generator 5 kW', 'Support Equipment', 'GEN-5K-01', 'good', 'available', 90, today()->addDays(45), 'fuel drained after use.'],
            ['GFR-EQ-009', 'Chainsaw', 'Rescue Tools', 'CS-4412', 'damaged', 'unavailable', 60, today()->subDays(10), 'chain brake damaged.'],
            ['GFR-EQ-010', 'Ladder 24 ft', 'Ladders', 'LAD-24-01', 'good', 'available', 90, today()->addDays(30), 'visual inspection passed.'],
            ['GFR-EQ-011', 'Old Hose 2.5" (retired)', 'Hoses & Nozzles', 'HOSE-OLD-01', 'damaged', 'unavailable', 180, null, 'archived for disposal.'],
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
                    'is_archived' => $code === 'GFR-EQ-011',
                    'notes' => $notes,
                ]
            );
        }

        $vehicles = [
            ['GFR-V-01', 'Fire Truck 1', 'ABC-1234', 'Fire Truck', 'good', 'available', 90, today()->addDays(15), '1,000-gallon pump.'],
            ['GFR-V-02', 'Rescue Ambulance', 'DEF-5678', 'Ambulance', 'good', 'available', 60, today()->addDays(7), 'BLS-equipped.'],
            ['GFR-V-03', 'Rescue Van', 'GHI-9012', 'Rescue Vehicle', 'needs_repair', 'unavailable', 60, today()->subDays(3), 'soft brake pedal reported.'],
            ['GFR-V-04', 'Water Tanker', 'JKL-3456', 'Tanker', 'good', 'available', 120, today()->addDays(40), '3,000-liter tank.'],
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
            ['Medical Gauze Rolls', 'Medical', 'box', 4, 10, 'low stock.'],
            ['Nylon Rope 12 mm', 'Rescue', 'meter', 120, 50, 'adequate stock.'],
            ['Fire Hose Coupling', 'Hoses', 'piece', 6, 5, 'near threshold.'],
            ['Safety Gloves', 'PPE', 'pair', 18, 20, 'low stock.'],
            ['Drinking Water 500 ml', 'Logistics', 'bottle', 48, 24, 'adequate stock.'],
            ['AA Batteries', 'Equipment', 'pack', 3, 6, 'low stock.'],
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
            ['Nylon Rope 12 mm', SupplyTransaction::TYPE_IN, 150, today()->subDays(20), 'opening stock'],
            ['Nylon Rope 12 mm', SupplyTransaction::TYPE_OUT, 30, today()->subDays(4), 'issued to rescue team'],
            ['Fire Hose Coupling', SupplyTransaction::TYPE_IN, 8, today()->subDays(18), 'opening stock'],
            ['Fire Hose Coupling', SupplyTransaction::TYPE_OUT, 2, today()->subDays(3), 'replacement for leaking hose'],
            ['Safety Gloves', SupplyTransaction::TYPE_IN, 30, today()->subDays(25), 'opening stock'],
            ['Safety Gloves', SupplyTransaction::TYPE_OUT, 12, today()->subDays(1), 'issued to duty crew'],
            ['Drinking Water 500 ml', SupplyTransaction::TYPE_IN, 72, today()->subDays(10), 'donation received'],
            ['Drinking Water 500 ml', SupplyTransaction::TYPE_OUT, 24, today()->subDays(2), 'consumed during operation'],
            ['AA Batteries', SupplyTransaction::TYPE_IN, 10, today()->subDays(30), 'opening stock'],
            ['AA Batteries', SupplyTransaction::TYPE_OUT, 7, today()->subDays(5), 'issued for flashlights'],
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
                'equipment_id' => $equipmentModels['GFR-EQ-002']->id,
                'scheduled_date' => today()->subDays(5),
            ],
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
                'remarks' => 'Coupling shows wear; flagged for repair.',
            ],
            [
                'equipment_id' => $equipmentModels['GFR-EQ-005']->id,
                'scheduled_date' => today()->addDays(3),
            ],
            [
                'vehicle_id' => $vehicleModels['GFR-V-02']->id,
                'scheduled_date' => today()->addDays(5),
            ],
            [
                'vehicle_id' => $vehicleModels['GFR-V-03']->id,
                'scheduled_date' => today()->subDays(3),
            ],
            [
                'vehicle_id' => $vehicleModels['GFR-V-01']->id,
                'scheduled_date' => today()->subDays(30),
                'inspection_date' => today()->subDays(30),
                'result' => 'passed',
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
                'photo' => true,
            ],
            [
                'title' => 'SCBA harness strap frayed',
                'equipment_id' => $equipmentModels['GFR-EQ-002']->id,
                'description' => 'The left shoulder harness strap is frayed near the buckle. Set #2 has been taken out of service.',
                'severity' => 'medium',
                'report_status' => IssueReport::STATUS_UNDER_REVIEW,
                'submitted_by' => $demoUser->id,
                'submitted_at' => now()->subDays(2),
            ],
            [
                'title' => 'Rescue van brake pedal feels soft',
                'vehicle_id' => $vehicleModels['GFR-V-03']->id,
                'description' => 'The brake pedal travels further than usual and feels soft when stopping. Vehicle is marked unavailable until checked.',
                'severity' => 'high',
                'report_status' => IssueReport::STATUS_APPROVED,
                'submitted_by' => $demoUser->id,
                'submitted_at' => now()->subDays(6),
                'reviewed_by' => $officer->id,
                'reviewed_at' => now()->subDays(5),
                'review_remarks' => 'Approved. Schedule corrective maintenance before returning the van to service.',
                'photo' => true,
            ],
            [
                'title' => 'Generator exhaust smells strongly of fuel',
                'equipment_id' => $equipmentModels['GFR-EQ-008']->id,
                'description' => 'A strong fuel smell was noticed after shutting down the generator. No visible leak was found.',
                'severity' => 'low',
                'report_status' => IssueReport::STATUS_REJECTED,
                'submitted_by' => $demoUser->id,
                'submitted_at' => now()->subDays(8),
                'reviewed_by' => $officer->id,
                'reviewed_at' => now()->subDays(7),
                'review_remarks' => 'Duplicate of the earlier fuel-line report. Monitor during the next scheduled service.',
            ],
            [
                'title' => 'First aid kit missing sterile bandages',
                'equipment_id' => $equipmentModels['GFR-EQ-007']->id,
                'description' => 'The first aid kit is missing two sterile bandage packs after the weekend medical coverage.',
                'severity' => 'medium',
                'report_status' => IssueReport::STATUS_SUBMITTED,
                'submitted_by' => $demoUser->id,
                'submitted_at' => now()->subDays(3),
            ],
        ];

        $reportModels = [];

        foreach ($reports as $data) {
            $needsPhoto = $data['photo'] ?? false;
            unset($data['photo']);

            $report = IssueReport::firstOrCreate(
                [
                    'title' => $data['title'],
                    'submitted_by' => $demoUser->id,
                    'equipment_id' => $data['equipment_id'] ?? null,
                    'vehicle_id' => $data['vehicle_id'] ?? null,
                ],
                $data
            );

            if ($needsPhoto && ! $report->photo_data) {
                $photo = $this->demoPhoto();

                if ($photo) {
                    $report->update([
                        'photo_mime' => $photo['mime'],
                        'photo_data' => $photo['data'],
                    ]);
                }
            }

            $reportModels[$data['title']] = $report;
        }

        $maintenance = [
            [
                'work_details' => 'Changed engine oil and filters, replaced front brake pads, and rotated the tires.',
                'vehicle_id' => $vehicleModels['GFR-V-01']->id,
                'maintenance_type' => 'preventive',
                'scheduled_date' => today()->subDays(12),
                'started_at' => now()->subDays(11),
                'completed_at' => now()->subDays(10),
                'status' => 'completed',
            ],
            [
                'work_details' => 'Replacing the leaking 1.5-inch hose coupling reported by the duty crew.',
                'equipment_id' => $equipmentModels['GFR-EQ-004']->id,
                'issue_report_id' => $reportModels['Fire hose coupling leaks under pressure']->id,
                'maintenance_type' => 'corrective',
                'scheduled_date' => today()->subDay(),
                'started_at' => now()->subDay(),
                'status' => 'in_progress',
            ],
            [
                'work_details' => 'Annual calibration and firmware check for the thermal imaging camera.',
                'equipment_id' => $equipmentModels['GFR-EQ-006']->id,
                'maintenance_type' => 'preventive',
                'scheduled_date' => today()->addDays(4),
                'status' => 'scheduled',
            ],
            [
                'work_details' => 'Inspect the brake system and replace components if needed.',
                'vehicle_id' => $vehicleModels['GFR-V-03']->id,
                'issue_report_id' => $reportModels['Rescue van brake pedal feels soft']->id,
                'maintenance_type' => 'corrective',
                'scheduled_date' => today()->addDays(2),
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
            ['asset.created', 'Registered equipment GFR-EQ-010 (Ladder 24 ft).', 10],
            ['personnel.assigned', 'Assigned Maria Santos to the rescue team lead rotation.', 8],
            ['inspection.recorded', 'Recorded inspection result for GFR-EQ-001 (passed).', 6],
            ['issue_report.reviewed', 'Approved issue report: Rescue van brake pedal feels soft.', 5],
            ['maintenance.completed', 'Completed preventive maintenance for Fire Truck 1.', 4],
            ['supply.stock_out', 'Issued 12 pairs of safety gloves to the duty crew.', 1],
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

    /**
     * Build a small sample JPEG without shipping a binary asset in the repo.
     *
     * @return array{mime: string, data: string}|null
     */
    private function demoPhoto(): ?array
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $image = imagecreatetruecolor(640, 420);

        if ($image === false) {
            return null;
        }

        $background = imagecolorallocate($image, 30, 36, 44);
        $accent = imagecolorallocate($image, 214, 108, 32);
        $white = imagecolorallocate($image, 245, 245, 245);

        imagefilledrectangle($image, 0, 0, 640, 420, $background);
        imagefilledrectangle($image, 0, 320, 640, 420, $accent);
        imagestring($image, 5, 28, 40, 'DEMO PHOTO', $white);
        imagestring($image, 3, 28, 90, 'Damaged hose coupling (sample image)', $white);
        imagestring($image, 3, 28, 120, 'Generated for FLAME QA and demo use only', $white);

        ob_start();
        imagejpeg($image, null, 80);
        $bytes = ob_get_clean();
        imagedestroy($image);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return ['mime' => 'image/jpeg', 'data' => base64_encode($bytes)];
    }
}
