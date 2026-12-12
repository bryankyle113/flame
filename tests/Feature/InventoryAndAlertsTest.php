<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Personnel as PersonnelRecord;
use App\Models\Role;
use App\Models\Supply;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private User $personnel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
        $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();

        $this->officer = User::create([
            'role_id' => $officerRole->id,
            'username' => 'officer_inv',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->personnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'personnel_inv',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }

    public function test_tc06_stock_out_greater_than_balance_is_rejected(): void
    {
        $supply = Supply::create([
            'name' => 'AFFF Foam Concentrate',
            'unit' => 'liters',
            'current_balance' => 10,
            'reorder_threshold' => 5,
        ]);

        $this->actingAs($this->officer)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_out',
                'quantity' => 15,
                'transaction_date' => '2026-11-25',
                'reference_or_remarks' => 'Attempted overdraw',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(10, $supply->fresh()->current_balance);
        $this->assertDatabaseCount('supply_transactions', 0);
    }

    public function test_empty_ledger_summaries_show_no_movement_instead_of_zero_deltas(): void
    {
        $this->actingAs($this->officer)
            ->get(route('supplies.transactions'))
            ->assertOk()
            ->assertSeeText('No movement')
            ->assertDontSeeText('+0')
            ->assertDontSeeText('-0');
    }

    public function test_stock_in_and_valid_stock_out_update_balance_and_create_ledger_records(): void
    {
        $supply = Supply::create([
            'name' => 'Nitrile Gloves',
            'unit' => 'boxes',
            'current_balance' => 10,
            'reorder_threshold' => 5,
        ]);

        $this->actingAs($this->officer)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_in',
                'quantity' => 5,
                'transaction_date' => '2026-11-25',
                'reference_or_remarks' => 'Restock batch',
            ])
            ->assertRedirect(route('supplies.show', $supply));

        $this->assertSame(15, $supply->fresh()->current_balance);

        $this->actingAs($this->officer)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_out',
                'quantity' => 11,
                'transaction_date' => '2026-11-25',
                'reference_or_remarks' => 'Drill distribution',
            ])
            ->assertRedirect(route('supplies.show', $supply));

        $this->assertSame(4, $supply->fresh()->current_balance);
        $this->assertDatabaseCount('supply_transactions', 2);

        // Personnel can record operational stock transactions
        $this->actingAs($this->personnel)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_in',
                'quantity' => 1,
                'transaction_date' => '2026-11-25',
            ])
            ->assertRedirect(route('supplies.show', $supply));

        $this->assertSame(5, $supply->fresh()->current_balance);
    }

    public function test_tc07_dashboard_displays_low_stock_and_overdue_inspection_alerts(): void
    {
        Supply::create([
            'name' => 'Medical Bandages',
            'unit' => 'packs',
            'current_balance' => 3,
            'reorder_threshold' => 5,
        ]);

        $eq = Equipment::create([
            'asset_code' => 'EQ-LAD-01',
            'name' => 'Extension Ladder',
            'category' => 'Rescue',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);

        Inspection::create([
            'equipment_id' => $eq->id,
            'scheduled_date' => today()->subDays(2)->format('Y-m-d'),
            'recorded_by' => $this->officer->id,
        ]);

        $response = $this->actingAs($this->officer)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Low-stock supplies');
        $response->assertSee('Medical Bandages');
        $response->assertSee('Overdue inspections');
        $response->assertSee('2 days late');
    }

    public function test_officer_dashboard_readiness_averages_available_category_percentages(): void
    {
        Equipment::create([
            'asset_code' => 'EQ-READY-01',
            'name' => 'Available Pump',
            'category' => 'Pump',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);
        Equipment::create([
            'asset_code' => 'EQ-READY-02',
            'name' => 'Unavailable Pump',
            'category' => 'Pump',
            'condition_status' => 'good',
            'availability_status' => 'unavailable',
        ]);
        Equipment::create([
            'asset_code' => 'EQ-READY-03',
            'name' => 'Damaged Pump',
            'category' => 'Pump',
            'condition_status' => 'needs_repair',
            'availability_status' => 'available',
        ]);
        Equipment::create([
            'asset_code' => 'EQ-READY-04',
            'name' => 'Archived Pump',
            'category' => 'Pump',
            'condition_status' => 'good',
            'availability_status' => 'available',
            'is_archived' => true,
        ]);

        foreach ([
            ['Available Member', 'available', true],
            ['On Duty Member', 'on_duty', true],
            ['Unavailable Member', 'unavailable', true],
            ['Inactive Member', 'available', false],
        ] as [$name, $availability, $isActive]) {
            PersonnelRecord::create([
                'full_name' => $name,
                'availability_status' => $availability,
                'is_active' => $isActive,
            ]);
        }

        Vehicle::create([
            'unit_code' => 'ENG-READY-01',
            'name' => 'Available Engine',
            'vehicle_type' => 'Pumper',
            'condition_status' => 'needs_repair',
            'availability_status' => 'available',
        ]);
        Vehicle::create([
            'unit_code' => 'ENG-READY-02',
            'name' => 'Unavailable Engine',
            'vehicle_type' => 'Pumper',
            'condition_status' => 'good',
            'availability_status' => 'unavailable',
        ]);
        Vehicle::create([
            'unit_code' => 'ENG-READY-03',
            'name' => 'Archived Engine',
            'vehicle_type' => 'Pumper',
            'condition_status' => 'good',
            'availability_status' => 'available',
            'is_archived' => true,
        ]);

        $response = $this->actingAs($this->officer)->get(route('dashboard'));

        $response->assertOk()
            ->assertSeeText('Station Readiness')
            ->assertSee('dashboard-alert-summary', false)
            ->assertSee('dashboard-readiness-card', false)
            ->assertSee('dashboard-readiness-status', false)
            ->assertSee('dashboard-readiness-footer', false)
            ->assertSee('dashboard-kpi-grid', false)
            ->assertSee('dashboard-overview-row', false)
            ->assertSee('--readiness-percent: 50', false)
            ->assertSeeText('50%')
            ->assertSeeText('Equipment')
            ->assertSeeText('1/3')
            ->assertSeeText('(33%)')
            ->assertSeeText('Personnel')
            ->assertSeeText('2/3')
            ->assertSeeText('(67%)')
            ->assertSeeText('Vehicles')
            ->assertSeeText('1/2')
            ->assertSeeText('(50%)')
            ->assertSeeText('Based on FLAME-recorded data only; not a readiness certification.');
    }

    public function test_officer_dashboard_shows_no_data_when_all_readiness_categories_are_empty(): void
    {
        $this->actingAs($this->officer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('No data')
            ->assertSeeText('Equipment')
            ->assertSeeText('0/0')
            ->assertSeeText('(No records)')
            ->assertSeeText('Personnel')
            ->assertSeeText('Vehicles');
    }

    public function test_officer_dashboard_averages_only_readiness_categories_with_records(): void
    {
        PersonnelRecord::create([
            'full_name' => 'Available Member',
            'availability_status' => 'available',
            'is_active' => true,
        ]);
        PersonnelRecord::create([
            'full_name' => 'Unavailable Member',
            'availability_status' => 'unavailable',
            'is_active' => true,
        ]);

        $this->actingAs($this->officer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('50%')
            ->assertSeeText('Equipment')
            ->assertSeeText('0/0')
            ->assertSeeText('(No records)')
            ->assertSeeText('Personnel')
            ->assertSeeText('1/2')
            ->assertSeeText('(50%)')
            ->assertSeeText('Vehicles');
    }

    public function test_officer_dashboard_groups_priority_alerts_and_date_schedules(): void
    {
        Supply::create([
            'name' => 'Medical Bandages',
            'unit' => 'packs',
            'current_balance' => 3,
            'reorder_threshold' => 5,
        ]);

        $equipment = Equipment::create([
            'asset_code' => 'EQ-LAD-02',
            'name' => 'Rescue Ladder',
            'category' => 'Rescue',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);

        Inspection::create([
            'equipment_id' => $equipment->id,
            'scheduled_date' => today()->subDay()->format('Y-m-d'),
            'recorded_by' => $this->officer->id,
        ]);

        $scheduleDate = today();
        $upcomingInspection = Inspection::create([
            'equipment_id' => $equipment->id,
            'scheduled_date' => $scheduleDate->format('Y-m-d'),
            'recorded_by' => $this->officer->id,
        ]);

        $maintenance = MaintenanceRecord::create([
            'equipment_id' => $equipment->id,
            'maintenance_type' => 'preventive',
            'scheduled_date' => $scheduleDate->format('Y-m-d'),
            'status' => 'scheduled',
            'work_details' => 'Scheduled inspection support.',
            'recorded_by' => $this->officer->id,
        ]);

        $pendingMaintenance = MaintenanceRecord::create([
            'equipment_id' => $equipment->id,
            'maintenance_type' => 'corrective',
            'scheduled_date' => $scheduleDate->format('Y-m-d'),
            'status' => 'pending',
            'work_details' => 'Awaiting scheduling.',
            'recorded_by' => $this->officer->id,
        ]);

        $reports = [];
        for ($index = 1; $index <= 4; $index++) {
            $reports[] = IssueReport::create([
                'equipment_id' => $equipment->id,
                'title' => "Dashboard report {$index}",
                'description' => 'Needs review.',
                'report_status' => $index === 1 ? IssueReport::STATUS_UNDER_REVIEW : IssueReport::STATUS_SUBMITTED,
                'submitted_by' => $this->personnel->id,
                'submitted_at' => now()->subMinutes($index),
            ]);
        }

        $response = $this->actingAs($this->officer)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('6 open alerts need attention')
            ->assertSeeText('Schedule Inspection')
            ->assertSee(route('inspections.create'), false)
            ->assertSeeText('New Maintenance')
            ->assertSee(route('maintenance.create'), false)
            ->assertSeeText('1 overdue inspection')
            ->assertSeeText('1 low-stock supply')
            ->assertSeeText('4 pending issue reports')
            ->assertSee('View all 4 reports')
            ->assertSee(route('issue-reports.show', $reports[0]))
            ->assertDontSee('Dashboard report 4')
            ->assertSee('1 day late')
            ->assertSee('Submitted')
            ->assertSee('Under Review')
            ->assertSee('All')
            ->assertSee('Overdue')
            ->assertSee('Issue Reports')
            ->assertSee('Low Stock')
            ->assertSee('data-dashboard-filter="all"', false)
            ->assertSee('data-dashboard-filter="overdue"', false)
            ->assertSee('data-dashboard-filter="issues"', false)
            ->assertSee('data-dashboard-filter="low_stock"', false)
            ->assertSee('data-dashboard-filter="inspections"', false)
            ->assertSee('data-dashboard-filter="maintenance"', false)
            ->assertSee('View full inspection schedule')
            ->assertSee('View full maintenance schedule')
            ->assertSee(route('inspections.show', $upcomingInspection))
            ->assertSee(route('maintenance.show', $maintenance))
            ->assertSee(route('maintenance.show', $pendingMaintenance));

        $html = $response->getContent();
        $this->assertStringNotContainsString('Overdue · 1 day', $html);
        $this->assertStringContainsString('dashboard-schedule-type is-inspection', $html);
        $this->assertStringContainsString('dashboard-schedule-type is-maintenance', $html);
        $this->assertStringContainsString('dashboard-status is-scheduled', $html);
        $this->assertStringContainsString('dashboard-status is-attention', $html);
        $this->assertStringContainsString('dashboard-status is-info', $html);
        $quickAccessPosition = strpos($html, 'Report Issue');
        $alertsPosition = strpos($html, 'Recent alerts');
        $schedulePosition = strpos($html, 'Upcoming schedule');
        $this->assertLessThan($alertsPosition, $quickAccessPosition);
        $this->assertLessThan($schedulePosition, $quickAccessPosition);

        $overduePosition = strpos($html, 'Overdue inspections');
        $pendingPosition = strpos($html, 'Pending issue reports', $overduePosition);
        $lowStockPosition = strpos($html, 'Low-stock supplies', $pendingPosition);
        $this->assertLessThan($pendingPosition, $overduePosition);
        $this->assertLessThan($lowStockPosition, $pendingPosition);
        $this->assertSame(1, substr_count($html, 'Today · '.$scheduleDate->format('M j')));
        $this->assertStringContainsString('3 items', $html);
    }

    public function test_personnel_dashboard_limits_issue_alerts_to_their_records_and_groups_inspections_by_date(): void
    {
        $equipment = Equipment::create([
            'asset_code' => 'EQ-LAD-03',
            'name' => 'Training Ladder',
            'category' => 'Rescue',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);

        $ownReport = IssueReport::create([
            'equipment_id' => $equipment->id,
            'title' => 'My submitted report',
            'description' => 'Needs review.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);

        $otherReport = IssueReport::create([
            'equipment_id' => $equipment->id,
            'title' => 'Another member report',
            'description' => 'Private to its submitter.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->officer->id,
            'submitted_at' => now(),
        ]);

        $firstDate = today()->addDays(1);
        $secondDate = today()->addDays(2);
        $inspections = [];
        foreach ([$firstDate, $firstDate, $secondDate] as $date) {
            $inspections[] = Inspection::create([
                'equipment_id' => $equipment->id,
                'scheduled_date' => $date->format('Y-m-d'),
                'recorded_by' => $this->officer->id,
            ]);
        }

        $response = $this->actingAs($this->personnel)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('dashboard-alert-summary', false)
            ->assertSee('dashboard-readiness-card', false)
            ->assertSee('dashboard-readiness-status', false)
            ->assertSee('dashboard-readiness-footer', false)
            ->assertSee('dashboard-kpi-grid', false)
            ->assertSee('dashboard-overview-row', false)
            ->assertSeeText('Station Readiness')
            ->assertSeeText('Based on FLAME-recorded data only; not a readiness certification.')
            ->assertSeeText('Report Issue')
            ->assertSeeText('Schedule Inspection')
            ->assertSeeText('New Maintenance')
            ->assertSeeText('Stock Ledger')
            ->assertSee('officer-dashboard-actions', false)
            ->assertDontSee('dashboard-quick-access-card', false)
            ->assertSee(route('inspections.index'), false)
            ->assertSee(route('maintenance.index'), false)
            ->assertSee(route('supplies.transactions'), false)
            ->assertDontSee(route('inspections.create'), false)
            ->assertDontSee(route('maintenance.create'), false)
            ->assertSeeText('Good')
            ->assertSeeText('Attention')
            ->assertSeeText('Available / On duty:')
            ->assertSeeText('Available:')
            ->assertSeeText('Low stock:')
            ->assertSee('My submitted report')
            ->assertDontSee('Another member report')
            ->assertSee(route('issue-reports.show', $ownReport))
            ->assertDontSee(route('issue-reports.show', $otherReport))
            ->assertSee('data-dashboard-filter="issues"', false)
            ->assertSee('View full inspection schedule')
            ->assertDontSee('data-dashboard-filter="maintenance"', false)
            ->assertDontSee('View full maintenance schedule')
            ->assertSee(route('inspections.show', $inspections[0]))
            ->assertSee($firstDate->format('l, M j'))
            ->assertSee($secondDate->format('l, M j'));

        $html = $response->getContent();
        $quickActionsPosition = strpos($html, 'officer-dashboard-actions');
        $alertsPosition = strpos($html, 'Recent alerts');
        $schedulePosition = strpos($html, 'Upcoming schedule');
        $this->assertSame(4, substr_count($html, 'dashboard-kpi-card'));
        $this->assertSame(1, substr_count($html, 'officer-dashboard-actions'));
        $this->assertLessThan($alertsPosition, $quickActionsPosition);
        $this->assertLessThan($schedulePosition, $quickActionsPosition);
        $this->assertSame(1, substr_count($html, $firstDate->format('l, M j')));
    }
}
