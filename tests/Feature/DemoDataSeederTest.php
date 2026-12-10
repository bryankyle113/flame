<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Role;
use App\Models\Supply;
use App\Models\SupplyTransaction;
use App\Models\Vehicle;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_creates_a_compact_story_with_essential_workflows(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('equipment', 2);
        $this->assertDatabaseCount('vehicles', 1);
        $this->assertDatabaseCount('supplies', 1);
        $this->assertDatabaseCount('assignments', 1);
        $this->assertDatabaseCount('inspections', 3);
        $this->assertDatabaseCount('issue_reports', 1);
        $this->assertDatabaseCount('maintenance_records', 1);
        $this->assertDatabaseCount('supply_transactions', 2);

        $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
        $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();
        $this->assertDatabaseHas('users', ['username' => 'officer', 'role_id' => $officerRole->id]);
        $this->assertDatabaseHas('users', ['username' => 'personnel', 'role_id' => $personnelRole->id]);

        $healthyEquipment = Equipment::where('asset_code', 'GFR-EQ-001')->firstOrFail();
        $hose = Equipment::where('asset_code', 'GFR-EQ-004')->firstOrFail();
        $this->assertSame('good', $healthyEquipment->condition_status);
        $this->assertSame('available', $healthyEquipment->availability_status);

        $inspection = Inspection::where('equipment_id', $hose->id)->firstOrFail();
        $this->assertSame('needs_attention', $inspection->result);

        $report = IssueReport::where('equipment_id', $hose->id)->firstOrFail();
        $this->assertSame(IssueReport::STATUS_SUBMITTED, $report->report_status);

        $maintenance = MaintenanceRecord::where('issue_report_id', $report->id)->firstOrFail();
        $this->assertSame('corrective', $maintenance->maintenance_type);
        $this->assertSame($hose->id, $maintenance->equipment_id);

        $supply = Supply::where('name', 'Medical Gauze Rolls')->firstOrFail();
        $this->assertLessThanOrEqual($supply->reorder_threshold, $supply->current_balance);

        $this->assertSame('available', Vehicle::where('unit_code', 'GFR-V-01')->firstOrFail()->availability_status);
    }

    public function test_reseeding_on_a_later_day_does_not_duplicate_demo_records(): void
    {
        try {
            Carbon::setTestNow('2026-01-05 12:00:00');
            $this->seed(DemoDataSeeder::class);

            $firstCounts = [
                Inspection::count(),
                IssueReport::count(),
                MaintenanceRecord::count(),
                SupplyTransaction::count(),
            ];

            Equipment::where('asset_code', 'GFR-EQ-004')->update(['notes' => 'Keep existing note']);
            Supply::where('name', 'Medical Gauze Rolls')->update(['current_balance' => 3]);

            Carbon::setTestNow('2026-01-12 12:00:00');
            $this->seed(DemoDataSeeder::class);

            $this->assertSame($firstCounts, [
                Inspection::count(),
                IssueReport::count(),
                MaintenanceRecord::count(),
                SupplyTransaction::count(),
            ]);
            $this->assertSame('Keep existing note', Equipment::where('asset_code', 'GFR-EQ-004')->value('notes'));
            $this->assertSame(3, (int) Supply::where('name', 'Medical Gauze Rolls')->value('current_balance'));
        } finally {
            Carbon::setTestNow();
        }
    }
}
