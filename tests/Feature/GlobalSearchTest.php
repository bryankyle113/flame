<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\Supply;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private User $personnel;

    private User $otherPersonnel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
        $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();

        $this->officer = User::create([
            'role_id' => $officerRole->id,
            'username' => 'search_officer',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->personnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'search_personnel',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->otherPersonnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'search_other',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }

    public function test_global_search_returns_results_from_each_requested_record_type(): void
    {
        $equipment = Equipment::create([
            'asset_code' => 'GS-EQ-01',
            'name' => 'Beacon rescue gear',
            'category' => 'Search tools',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);
        $vehicle = Vehicle::create([
            'unit_code' => 'GS-VEH-01',
            'name' => 'Beacon response unit',
            'vehicle_type' => 'Rescue',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);
        $supply = Supply::create([
            'name' => 'Beacon medical packs',
            'unit' => 'packs',
            'current_balance' => 12,
            'reorder_threshold' => 3,
        ]);
        $person = Personnel::create([
            'full_name' => 'Beacon Searcher',
            'badge_number' => 'GS-101',
            'availability_status' => 'available',
        ]);
        $inspection = Inspection::create([
            'equipment_id' => $equipment->id,
            'scheduled_date' => today(),
            'remarks' => 'Beacon inspection detail',
            'recorded_by' => $this->officer->id,
        ]);
        $maintenance = MaintenanceRecord::create([
            'equipment_id' => $equipment->id,
            'maintenance_type' => 'preventive',
            'status' => 'scheduled',
            'work_details' => 'Beacon maintenance detail',
            'recorded_by' => $this->officer->id,
        ]);
        $report = IssueReport::create([
            'vehicle_id' => $vehicle->id,
            'title' => 'Beacon issue report',
            'description' => 'Test report description.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->officer)
            ->get(route('search.index', ['q' => 'Beacon']))
            ->assertOk()
            ->assertSee('Equipment')
            ->assertSee('Vehicles')
            ->assertSee('Supplies')
            ->assertSee('Personnel')
            ->assertSee('Inspections')
            ->assertSee('Maintenance')
            ->assertSee('Issue Reports')
            ->assertSee(route('equipment.show', $equipment))
            ->assertSee(route('vehicles.show', $vehicle))
            ->assertSee(route('supplies.show', $supply))
            ->assertSee(route('personnel.show', $person))
            ->assertSee(route('inspections.show', $inspection))
            ->assertSee(route('maintenance.show', $maintenance))
            ->assertSee(route('issue-reports.show', $report));
    }

    public function test_personnel_search_only_returns_their_own_issue_reports(): void
    {
        $equipment = Equipment::create([
            'asset_code' => 'GS-EQ-02',
            'name' => 'Search equipment',
            'category' => 'Tools',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);
        $ownReport = IssueReport::create([
            'equipment_id' => $equipment->id,
            'title' => 'Beacon personal report',
            'description' => 'Own report details.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);
        $otherReport = IssueReport::create([
            'equipment_id' => $equipment->id,
            'title' => 'Beacon private report',
            'description' => 'Another person report details.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->otherPersonnel->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->personnel)
            ->get(route('search.index', ['q' => 'Beacon']))
            ->assertOk()
            ->assertSee('Beacon personal report')
            ->assertSee(route('issue-reports.show', $ownReport))
            ->assertDontSee('Beacon private report')
            ->assertDontSee(route('issue-reports.show', $otherReport));

        $this->actingAs($this->officer)
            ->get(route('search.index', ['q' => 'Beacon']))
            ->assertSee('Beacon private report')
            ->assertSee(route('issue-reports.show', $otherReport));
    }

    public function test_mobile_header_search_is_compact_and_accessible(): void
    {
        $response = $this->actingAs($this->personnel)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('action="'.route('search.index').'"', false)
            ->assertSee('id="flameGlobalSearch"', false)
            ->assertSee('aria-controls="flameGlobalSearch"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Open search"', false)
            ->assertSee('aria-label="Search all FLAME records"', false)
            ->assertSee('class="flame-header-end d-flex align-items-center gap-2"', false)
            ->assertSee('class="d-none d-lg-inline">Notifications</span>', false)
            ->assertSee('Search FLAME...')
            ->assertSee('type="submit"', false);

        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'class="flame-header-end d-flex align-items-center gap-2"'),
            strpos($html, 'id="flameGlobalSearch"')
        );
    }

    public function test_mobile_header_search_stays_open_on_search_results(): void
    {
        $this->actingAs($this->personnel)
            ->get(route('search.index', ['q' => 'Beacon']))
            ->assertOk()
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('aria-label="Close search"', false)
            ->assertSee('flame-header-search flex-grow-1 is-open', false)
            ->assertSee('value="Beacon"', false);
    }
}
