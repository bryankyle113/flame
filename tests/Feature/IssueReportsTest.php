<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IssueReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private User $personnel;

    private User $otherPersonnel;

    private Equipment $equipment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
        $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();

        $this->officer = User::create([
            'role_id' => $officerRole->id,
            'username' => 'officer_ir',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->personnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'personnel_ir',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->otherPersonnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'personnel_other',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->equipment = Equipment::create([
            'asset_code' => 'EQ-SCBA-99',
            'name' => 'SCBA #99',
            'category' => 'Breathing Apparatus',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);
    }

    public function test_tc02_personnel_submits_issue_report_without_silently_changing_asset_condition(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->personnel)->post(route('issue-reports.store'), [
            'asset_type' => 'equipment',
            'equipment_id' => $this->equipment->id,
            'title' => 'Cracked pressure gauge',
            'description' => 'Gauge glass is cracked after drill.',
            'severity' => 'high',
            'photo' => UploadedFile::fake()->image('damage.jpg'),
        ]);

        $report = IssueReport::firstOrFail();
        $response->assertRedirect(route('issue-reports.show', $report));

        $this->assertSame(IssueReport::STATUS_SUBMITTED, $report->report_status);
        $this->assertNotNull($report->photo_path);
        Storage::disk('local')->assertExists($report->photo_path);

        // A database copy keeps the photo available when the disk is ephemeral.
        $this->assertNotNull($report->photo_data);
        $this->assertSame('image/jpeg', $report->photo_mime);
        Storage::disk('local')->delete($report->photo_path);

        // Official asset condition must NOT silently change on unverified submission
        $this->assertSame('good', $this->equipment->fresh()->condition_status);

        // Owner and Officer can view report & photo; another Personnel gets 403
        $this->actingAs($this->personnel)->get(route('issue-reports.photo', $report))->assertOk();
        $this->actingAs($this->officer)->get(route('issue-reports.photo', $report))->assertOk();
        $this->actingAs($this->otherPersonnel)->get(route('issue-reports.show', $report))->assertForbidden();
        $this->actingAs($this->otherPersonnel)->get(route('issue-reports.photo', $report))->assertForbidden();
    }

    public function test_report_detail_shows_linked_asset_status_history_and_database_photo(): void
    {
        $this->equipment->update([
            'condition_status' => 'needs_repair',
            'availability_status' => 'unavailable',
            'next_inspection_due' => today()->addDays(14),
        ]);

        $inspection = Inspection::create([
            'equipment_id' => $this->equipment->id,
            'scheduled_date' => today()->subDays(2),
            'inspection_date' => today()->subDays(2),
            'result' => 'needs_attention',
            'recorded_by' => $this->officer->id,
        ]);

        $maintenance = MaintenanceRecord::create([
            'equipment_id' => $this->equipment->id,
            'maintenance_type' => 'corrective',
            'scheduled_date' => today()->subDay(),
            'status' => 'completed',
            'work_details' => 'Replaced damaged harness strap.',
            'recorded_by' => $this->officer->id,
        ]);

        $report = IssueReport::create([
            'equipment_id' => $this->equipment->id,
            'title' => 'Frayed harness strap',
            'description' => 'The shoulder strap is frayed.',
            'photo_mime' => 'image/jpeg',
            'photo_data' => base64_encode('demo-photo'),
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->personnel)
            ->get(route('issue-reports.show', $report))
            ->assertOk()
            ->assertSee('Needs Repair')
            ->assertSee('Unavailable')
            ->assertSee($this->equipment->next_inspection_due->format('M d, Y'))
            ->assertSee(route('inspections.show', $inspection))
            ->assertSee('Needs Attention')
            ->assertSee(route('maintenance.show', $maintenance))
            ->assertSee('Completed')
            ->assertSee('Attached Photo')
            ->assertSee(route('issue-reports.photo', $report));
    }

    public function test_tc03_officer_rejecting_report_requires_remarks(): void
    {
        $report = IssueReport::create([
            'equipment_id' => $this->equipment->id,
            'title' => 'Minor scratch',
            'description' => 'Surface scratch on tank.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->officer)
            ->patch(route('issue-reports.review', $report), [
                'report_status' => IssueReport::STATUS_REJECTED,
                'review_remarks' => '',
            ])
            ->assertSessionHasErrors('review_remarks');

        $this->assertSame(IssueReport::STATUS_SUBMITTED, $report->fresh()->report_status);
    }

    public function test_tc04_officer_approves_report_and_records_review_metadata(): void
    {
        $report = IssueReport::create([
            'equipment_id' => $this->equipment->id,
            'title' => 'Straps frayed',
            'description' => 'Shoulder harness strap is frayed.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->officer)
            ->patch(route('issue-reports.review', $report), [
                'report_status' => IssueReport::STATUS_APPROVED,
                'review_remarks' => 'Verified; schedule harness replacement.',
                'update_asset_condition' => 'needs_repair',
            ])
            ->assertRedirect(route('issue-reports.show', $report));

        $report->refresh();
        $this->assertSame(IssueReport::STATUS_APPROVED, $report->report_status);
        $this->assertSame($this->officer->id, $report->reviewed_by);
        $this->assertNotNull($report->reviewed_at);
        $this->assertSame('needs_repair', $this->equipment->fresh()->condition_status);

        // Personnel cannot call the review endpoint
        $this->actingAs($this->personnel)
            ->patch(route('issue-reports.review', $report), [
                'report_status' => IssueReport::STATUS_REJECTED,
                'review_remarks' => 'Attempted bypass',
            ])
            ->assertForbidden();
    }

    public function test_issue_report_list_combines_filters_and_sorts_by_severity_then_submission_time(): void
    {
        $createReport = function (string $title, string $severity, string $status, $submittedAt): IssueReport {
            return IssueReport::create([
                'equipment_id' => $this->equipment->id,
                'title' => $title,
                'description' => $title === 'Valve high' ? 'Valve check needed.' : 'Gauge check needed.',
                'severity' => $severity,
                'report_status' => $status,
                'submitted_by' => $this->personnel->id,
                'submitted_at' => $submittedAt,
            ]);
        };

        $highOld = $createReport('Gauge high old', 'high', IssueReport::STATUS_APPROVED, now()->subDays(2));
        $createReport('Gauge high new', 'high', IssueReport::STATUS_SUBMITTED, now());
        $createReport('Gauge medium', 'medium', IssueReport::STATUS_APPROVED, now()->subDay());
        $createReport('Gauge low', 'low', IssueReport::STATUS_APPROVED, now()->subDays(3));
        $createReport('Valve high', 'high', IssueReport::STATUS_APPROVED, now()->subHours(2));

        $this->actingAs($this->officer)
            ->get(route('issue-reports.index', [
                'status' => IssueReport::STATUS_APPROVED,
                'severity' => 'high',
                'q' => 'gauge',
                'sort' => 'severity',
            ]))
            ->assertOk()
            ->assertSee($highOld->title)
            ->assertDontSee('Gauge high new')
            ->assertDontSee('Gauge medium')
            ->assertDontSee('Gauge low')
            ->assertDontSee('Valve high');

        $this->actingAs($this->officer)
            ->get(route('issue-reports.index', ['sort' => 'severity']))
            ->assertOk()
            ->assertSeeInOrder([
                'Gauge high new',
                'Valve high',
                'Gauge high old',
                'Gauge medium',
                'Gauge low',
            ]);
    }

    public function test_personnel_issue_report_list_remains_limited_to_their_own_reports_with_filters(): void
    {
        $ownReport = IssueReport::create([
            'equipment_id' => $this->equipment->id,
            'title' => 'My high report',
            'description' => 'Own report.',
            'severity' => 'high',
            'report_status' => IssueReport::STATUS_APPROVED,
            'submitted_by' => $this->personnel->id,
            'submitted_at' => now(),
        ]);
        IssueReport::create([
            'equipment_id' => $this->equipment->id,
            'title' => 'Other high report',
            'description' => 'Another personnel report.',
            'severity' => 'high',
            'report_status' => IssueReport::STATUS_APPROVED,
            'submitted_by' => $this->otherPersonnel->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->personnel)
            ->get(route('issue-reports.index', [
                'severity' => 'high',
                'status' => IssueReport::STATUS_APPROVED,
                'sort' => 'severity',
            ]))
            ->assertOk()
            ->assertSee($ownReport->title)
            ->assertDontSee('Other high report');
    }
}
