<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InspectionsAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private User $personnel;

    private Equipment $equipment;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
        $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();

        $this->officer = User::create([
            'role_id' => $officerRole->id,
            'username' => 'officer_im',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->personnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'personnel_im',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->equipment = Equipment::create([
            'asset_code' => 'EQ-NOZ-01',
            'name' => 'Fire Nozzle #1',
            'category' => 'Nozzle',
            'condition_status' => 'good',
            'availability_status' => 'available',
            'inspection_interval_days' => 30,
        ]);

        $this->vehicle = Vehicle::create([
            'unit_code' => 'ENG-02',
            'name' => 'Engine 2',
            'vehicle_type' => 'Pumper',
            'condition_status' => 'needs_repair',
            'availability_status' => 'unavailable',
        ]);
    }

    public function test_tc05_officer_schedules_and_records_inspection_and_updates_next_due_date(): void
    {
        $this->actingAs($this->officer)
            ->post(route('inspections.store'), [
                'asset_type' => 'equipment',
                'equipment_id' => $this->equipment->id,
                'scheduled_date' => '2026-11-25',
            ]);

        $inspection = Inspection::firstOrFail();

        $this->actingAs($this->officer)
            ->patch(route('inspections.record', $inspection), [
                'inspection_date' => '2026-11-25',
                'result' => 'passed',
                'remarks' => 'All seals intact.',
            ])
            ->assertRedirect(route('inspections.show', $inspection));

        $inspection->refresh();
        $this->assertSame('passed', $inspection->result);
        $this->assertSame('2026-12-25', $this->equipment->fresh()->next_inspection_due->format('Y-m-d'));
    }

    public function test_officer_can_create_preventive_and_issue_linked_maintenance_and_complete_it(): void
    {
        // Preventive maintenance without issue report
        $this->actingAs($this->officer)
            ->post(route('maintenance.store'), [
                'asset_type' => 'equipment',
                'equipment_id' => $this->equipment->id,
                'maintenance_type' => 'preventive',
                'status' => 'scheduled',
                'scheduled_date' => '2026-12-01',
                'work_details' => 'Lubricate couplings.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('maintenance_records', [
            'equipment_id' => $this->equipment->id,
            'maintenance_type' => 'preventive',
            'issue_report_id' => null,
        ]);

        // Corrective maintenance linked to an issue report
        $report = IssueReport::create([
            'vehicle_id' => $this->vehicle->id,
            'title' => 'Pump leak',
            'description' => 'Water leaking from main pump seal.',
            'report_status' => IssueReport::STATUS_APPROVED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->officer)
            ->post(route('maintenance.store'), [
                'asset_type' => 'vehicle',
                'vehicle_id' => $this->vehicle->id,
                'issue_report_id' => $report->id,
                'maintenance_type' => 'corrective',
                'status' => 'in_progress',
                'work_details' => 'Replace pump seal.',
            ]);

        $corrective = MaintenanceRecord::where('issue_report_id', $report->id)->firstOrFail();

        $this->actingAs($this->officer)
            ->patch(route('maintenance.updateStatus', $corrective), [
                'status' => 'completed',
                'work_details' => 'Replaced pump seal and pressure tested.',
                'asset_condition' => 'good',
                'asset_availability' => 'available',
            ])
            ->assertRedirect(route('maintenance.show', $corrective));

        $corrective->refresh();
        $this->assertSame('completed', $corrective->status);
        $this->assertNotNull($corrective->completed_at);
        $this->assertSame('good', $this->vehicle->fresh()->condition_status);
        $this->assertSame('available', $this->vehicle->fresh()->availability_status);
    }

    public function test_personnel_can_record_inspections_but_cannot_schedule_or_mutate_maintenance(): void
    {
        $this->actingAs($this->personnel)->get(route('inspections.index'))->assertOk();
        $this->actingAs($this->personnel)->get(route('maintenance.index'))->assertOk();

        $this->actingAs($this->personnel)->get(route('inspections.create'))->assertForbidden();
        $this->actingAs($this->personnel)->post(route('inspections.store'), [])->assertForbidden();

        $inspection = Inspection::create([
            'equipment_id' => $this->equipment->id,
            'scheduled_date' => '2026-11-25',
            'recorded_by' => $this->officer->id,
        ]);

        $this->actingAs($this->personnel)
            ->patch(route('inspections.record', $inspection), [
                'inspection_date' => '2026-11-25',
                'result' => 'passed',
                'remarks' => 'Recorded by personnel.',
            ])
            ->assertRedirect(route('inspections.show', $inspection));

        $this->assertSame('passed', $inspection->fresh()->result);

        $this->actingAs($this->personnel)->get(route('maintenance.create'))->assertForbidden();
        $this->actingAs($this->personnel)->post(route('maintenance.store'), [])->assertForbidden();
    }

    public function test_inspection_work_views_cover_attention_scheduled_recent_and_date_boundaries(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));

        $createInspection = function (string $scheduledDate, ?string $inspectionDate = null, ?string $result = null, ?User $recorder = null): Inspection {
            return Inspection::create([
                'equipment_id' => $this->equipment->id,
                'scheduled_date' => $scheduledDate,
                'inspection_date' => $inspectionDate,
                'result' => $result,
                'recorded_by' => ($recorder ?? $this->officer)->id,
            ]);
        };

        $overdue = $createInspection('2026-12-10');
        $scheduledToday = $createInspection('2026-12-11');
        $scheduledFuture = $createInspection('2026-12-12');
        $needsAttentionToday = $createInspection('2026-12-10', '2026-12-11', 'needs_attention', $this->personnel);
        $failedYesterday = $createInspection('2026-12-09', '2026-12-10', 'failed');
        $passedEarlier = $createInspection('2026-12-08', '2026-12-09', 'passed');

        $this->actingAs($this->officer)
            ->get(route('inspections.index', ['filter' => 'needs_attention']))
            ->assertOk()
            ->assertSee(route('inspections.show', $overdue))
            ->assertSee(route('inspections.show', $needsAttentionToday))
            ->assertSee(route('inspections.show', $failedYesterday))
            ->assertDontSee(route('inspections.show', $scheduledToday))
            ->assertDontSee(route('inspections.show', $scheduledFuture))
            ->assertDontSee(route('inspections.show', $passedEarlier));

        $this->actingAs($this->personnel)
            ->get(route('inspections.index', ['filter' => 'scheduled']))
            ->assertOk()
            ->assertSee(route('inspections.show', $scheduledToday))
            ->assertSee(route('inspections.show', $scheduledFuture))
            ->assertDontSee(route('inspections.show', $overdue))
            ->assertDontSee(route('inspections.show', $needsAttentionToday));

        $this->actingAs($this->officer)
            ->get(route('inspections.index', ['filter' => 'recently_completed']))
            ->assertOk()
            ->assertSeeInOrder([
                route('inspections.show', $needsAttentionToday),
                route('inspections.show', $failedYesterday),
                route('inspections.show', $passedEarlier),
            ])
            ->assertSee($this->personnel->username)
            ->assertSee($this->officer->username);

        $this->actingAs($this->officer)
            ->get(route('inspections.index', ['filter' => 'all']))
            ->assertOk()
            ->assertSee(route('inspections.show', $overdue))
            ->assertSee(route('inspections.show', $scheduledToday))
            ->assertSee(route('inspections.show', $passedEarlier));
    }

    public function test_maintenance_list_prioritizes_active_work_and_sorts_dates_with_nulls_last(): void
    {
        $createRecord = function (string $status, ?string $scheduledDate = null, ?string $completedAt = null): MaintenanceRecord {
            $record = MaintenanceRecord::create([
                'equipment_id' => $this->equipment->id,
                'maintenance_type' => 'corrective',
                'scheduled_date' => $scheduledDate,
                'status' => $status,
                'work_details' => 'Maintenance test record.',
                'recorded_by' => $this->officer->id,
            ]);

            if ($completedAt !== null) {
                $record->forceFill(['completed_at' => $completedAt])->saveQuietly();
            }

            return $record;
        };

        $inProgressSoon = $createRecord('in_progress', today()->addDay()->toDateString());
        $inProgressUnscheduled = $createRecord('in_progress');
        $pendingSoon = $createRecord('pending', today()->addDays(2)->toDateString());
        $pendingUnscheduled = $createRecord('pending');
        $scheduledToday = $createRecord('scheduled', today()->toDateString());
        $completedOld = $createRecord('completed', today()->subDays(10)->toDateString(), now()->subDays(2)->toDateTimeString());
        $cancelled = $createRecord('cancelled', today()->toDateString());
        $completedNew = $createRecord('completed', today()->subDays(5)->toDateString(), now()->subDay()->toDateTimeString());

        $this->actingAs($this->officer)
            ->get(route('maintenance.index'))
            ->assertOk()
            ->assertSeeInOrder([
                route('maintenance.show', $inProgressSoon),
                route('maintenance.show', $inProgressUnscheduled),
                route('maintenance.show', $pendingSoon),
                route('maintenance.show', $pendingUnscheduled),
                route('maintenance.show', $scheduledToday),
                route('maintenance.show', $cancelled),
                route('maintenance.show', $completedNew),
                route('maintenance.show', $completedOld),
            ]);

        $this->actingAs($this->officer)
            ->get(route('maintenance.index', ['status' => 'pending', 'type' => 'corrective']))
            ->assertOk()
            ->assertSeeInOrder([
                route('maintenance.show', $pendingSoon),
                route('maintenance.show', $pendingUnscheduled),
            ])
            ->assertDontSee(route('maintenance.show', $inProgressSoon))
            ->assertDontSee(route('maintenance.show', $completedNew));
    }
}
