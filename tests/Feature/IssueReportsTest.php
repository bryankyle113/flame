<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\IssueReport;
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
}
