<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\InAppNotification;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Role;
use App\Models\Supply;
use App\Models\User;
use App\Services\EventNotificationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InAppNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private User $personnel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->officer = $this->createUser(Role::OFFICER, 'notification_officer');
        $this->personnel = $this->createUser(Role::PERSONNEL, 'notification_personnel');
    }

    public function test_issue_submission_notifies_active_officers_but_not_the_submitter_or_inactive_users(): void
    {
        $anotherOfficer = $this->createUser(Role::OFFICER, 'another_notification_officer');
        $inactiveOfficer = $this->createUser(Role::OFFICER, 'inactive_notification_officer');
        $inactiveOfficer->update(['account_status' => User::STATUS_INACTIVE]);
        $equipment = $this->createEquipment();

        $this->actingAs($this->personnel)
            ->post(route('issue-reports.store'), [
                'asset_type' => 'equipment',
                'equipment_id' => $equipment->id,
                'title' => 'Damaged ladder',
                'description' => 'The ladder has a damaged rung.',
                'severity' => 'high',
            ])
            ->assertRedirect();

        $report = IssueReport::query()->where('title', 'Damaged ladder')->firstOrFail();

        foreach ([$this->officer, $anotherOfficer] as $recipient) {
            $this->assertDatabaseHas('in_app_notifications', [
                'user_id' => $recipient->id,
                'source_type' => 'issue_report',
                'source_id' => $report->id,
                'event_key' => 'submitted',
                'category' => 'issue_report_submitted',
            ]);
        }

        $this->assertDatabaseMissing('in_app_notifications', [
            'user_id' => $this->personnel->id,
            'source_id' => $report->id,
        ]);
        $this->assertDatabaseMissing('in_app_notifications', [
            'user_id' => $inactiveOfficer->id,
            'source_id' => $report->id,
        ]);
    }

    public function test_issue_status_events_are_deduplicated_and_read_state_does_not_change_the_report(): void
    {
        $equipment = $this->createEquipment();
        $report = $this->createIssueReport($this->personnel, $equipment, 'Review pending');

        $this->actingAs($this->officer)
            ->patch(route('issue-reports.review', $report), [
                'report_status' => IssueReport::STATUS_UNDER_REVIEW,
            ])
            ->assertRedirect(route('issue-reports.show', $report));

        app(EventNotificationService::class)->issueReportStatusChanged(
            $report->fresh(),
            IssueReport::STATUS_SUBMITTED,
            $this->officer
        );

        $this->assertDatabaseCount('in_app_notifications', 1);
        $firstNotification = InAppNotification::query()->firstOrFail();
        $this->assertSame($this->personnel->id, $firstNotification->user_id);
        $this->assertSame('status:submitted:under_review', $firstNotification->event_key);

        $this->actingAs($this->officer)
            ->patch(route('issue-reports.review', $report), [
                'report_status' => IssueReport::STATUS_APPROVED,
            ])
            ->assertRedirect(route('issue-reports.show', $report));

        $secondNotification = InAppNotification::query()
            ->where('event_key', 'status:under_review:approved')
            ->firstOrFail();

        $this->actingAs($this->personnel)
            ->post(route('notifications.read', $firstNotification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($firstNotification->fresh()->read_at);
        $this->assertNull($secondNotification->fresh()->read_at);
        $this->assertSame(IssueReport::STATUS_APPROVED, $report->fresh()->report_status);
        $this->assertDatabaseCount('in_app_notifications', 2);
    }

    public function test_maintenance_status_changes_notify_the_record_creator_once(): void
    {
        $anotherOfficer = $this->createUser(Role::OFFICER, 'maintenance_updater');
        $equipment = $this->createEquipment();
        $record = MaintenanceRecord::create([
            'equipment_id' => $equipment->id,
            'maintenance_type' => 'corrective',
            'status' => 'pending',
            'work_details' => 'Replace damaged rung.',
            'recorded_by' => $this->officer->id,
        ]);

        $payload = [
            'status' => 'in_progress',
            'work_details' => 'Replacing damaged rung.',
        ];

        $this->actingAs($anotherOfficer)
            ->patch(route('maintenance.updateStatus', $record), $payload)
            ->assertRedirect(route('maintenance.show', $record));

        $this->patch(route('maintenance.updateStatus', $record), $payload)
            ->assertRedirect(route('maintenance.show', $record));

        $this->assertDatabaseCount('in_app_notifications', 1);
        $this->assertDatabaseHas('in_app_notifications', [
            'user_id' => $this->officer->id,
            'source_type' => 'maintenance_record',
            'source_id' => $record->id,
            'event_key' => 'status:pending:in_progress',
            'category' => 'maintenance_status_changed',
        ]);
        $this->assertDatabaseMissing('in_app_notifications', [
            'user_id' => $anotherOfficer->id,
            'source_id' => $record->id,
        ]);
    }

    public function test_state_sync_alerts_stay_on_the_dashboard_and_are_not_added_to_the_inbox(): void
    {
        $equipment = $this->createEquipment();
        Inspection::create([
            'equipment_id' => $equipment->id,
            'scheduled_date' => today()->subDay()->format('Y-m-d'),
            'recorded_by' => $this->officer->id,
        ]);
        Supply::create([
            'name' => 'First aid gauze',
            'unit' => 'packs',
            'current_balance' => 2,
            'reorder_threshold' => 5,
        ]);
        $this->createIssueReport($this->personnel, $equipment, 'Pending dashboard report');

        $this->actingAs($this->officer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Overdue inspection')
            ->assertDontSee('Low-stock supply')
            ->assertDontSee('Pending dashboard report');

        $this->assertDatabaseCount('in_app_notifications', 0);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Overdue inspections')
            ->assertSee('Low-stock supplies')
            ->assertSee('Pending issue reports');
    }

    public function test_legacy_notifications_remain_as_read_history_without_counting_as_unread(): void
    {
        $equipment = $this->createEquipment();
        $report = $this->createIssueReport($this->personnel, $equipment, 'Historic report');
        $notification = InAppNotification::create([
            'user_id' => $this->officer->id,
            'category' => 'overdue_inspection',
            'source_type' => 'issue_report',
            'source_id' => $report->id,
            'event_key' => 'legacy',
            'title' => 'Historic reminder',
            'message' => 'Preserved notification history.',
            'action_url' => route('issue-reports.show', $report, false),
            'read_at' => now(),
        ]);

        $this->actingAs($this->officer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('0 unread notifications')
            ->assertSee('Historic reminder')
            ->assertSee('Read');

        $this->assertDatabaseHas('in_app_notifications', [
            'id' => $notification->id,
            'category' => 'overdue_inspection',
            'event_key' => 'legacy',
        ]);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $equipment = $this->createEquipment();
        $report = $this->createIssueReport($this->personnel, $equipment, 'Private report');
        $notification = InAppNotification::create([
            'user_id' => $this->personnel->id,
            'category' => 'issue_report_status_changed',
            'source_type' => 'issue_report',
            'source_id' => $report->id,
            'event_key' => 'status:submitted:under_review',
            'title' => 'Issue report Under Review',
            'message' => $report->title,
            'action_url' => route('issue-reports.show', $report, false),
        ]);
        $anotherPersonnel = $this->createUser(Role::PERSONNEL, 'another_personnel');

        $this->actingAs($anotherPersonnel)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    private function createUser(string $roleName, string $username): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        return User::create([
            'role_id' => $role->id,
            'username' => $username,
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }

    private function createEquipment(): Equipment
    {
        return Equipment::create([
            'asset_code' => 'EQ-NOTIF-01',
            'name' => 'Rescue Ladder',
            'category' => 'Rescue',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);
    }

    private function createIssueReport(User $submitter, Equipment $equipment, string $title): IssueReport
    {
        return IssueReport::create([
            'equipment_id' => $equipment->id,
            'title' => $title,
            'description' => 'Needs review.',
            'report_status' => IssueReport::STATUS_SUBMITTED,
            'submitted_by' => $submitter->id,
            'submitted_at' => now(),
        ]);
    }
}
