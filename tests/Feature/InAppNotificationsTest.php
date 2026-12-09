<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\InAppNotification;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\Role;
use App\Models\Supply;
use App\Models\User;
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

    public function test_notifications_are_scoped_by_role_and_report_owner(): void
    {
        $equipment = $this->createEquipment();
        $inspection = Inspection::create([
            'equipment_id' => $equipment->id,
            'scheduled_date' => today()->subDay()->format('Y-m-d'),
            'recorded_by' => $this->officer->id,
        ]);
        $supply = Supply::create([
            'name' => 'First aid gauze',
            'unit' => 'packs',
            'current_balance' => 2,
            'reorder_threshold' => 5,
        ]);
        $ownReport = $this->createIssueReport($this->personnel, $equipment, 'My report');
        $otherReport = $this->createIssueReport($this->officer, $equipment, 'Officer report');

        $this->actingAs($this->officer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Overdue inspection')
            ->assertSee('Low-stock supply')
            ->assertSee($ownReport->title)
            ->assertSee($otherReport->title)
            ->assertSee(route('inspections.show', $inspection, false))
            ->assertSee(route('supplies.show', $supply, false));

        $this->actingAs($this->personnel)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($ownReport->title)
            ->assertDontSee($otherReport->title)
            ->assertDontSee('Overdue inspection')
            ->assertDontSee('Low-stock supply');

        $this->assertDatabaseHas('in_app_notifications', [
            'user_id' => $this->officer->id,
            'source_type' => 'issue_report',
            'source_id' => $ownReport->id,
        ]);
        $this->assertDatabaseHas('in_app_notifications', [
            'user_id' => $this->personnel->id,
            'source_type' => 'issue_report',
            'source_id' => $ownReport->id,
        ]);
        $this->assertDatabaseMissing('in_app_notifications', [
            'user_id' => $this->personnel->id,
            'source_type' => 'issue_report',
            'source_id' => $otherReport->id,
        ]);
    }

    public function test_repeated_sync_deduplicates_an_open_source_and_read_does_not_resolve_it(): void
    {
        $equipment = $this->createEquipment();
        $report = $this->createIssueReport($this->personnel, $equipment, 'Review pending');

        $this->actingAs($this->personnel)
            ->get(route('notifications.index'))
            ->assertOk();
        $notification = InAppNotification::query()
            ->where('user_id', $this->personnel->id)
            ->where('source_type', 'issue_report')
            ->where('source_id', $report->id)
            ->firstOrFail();
        $createdAt = $notification->created_at;

        $this->get(route('notifications.index'))->assertOk();

        $this->assertDatabaseCount('in_app_notifications', 1);
        $this->assertEquals($createdAt, $notification->fresh()->created_at);

        $this->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $notification->refresh();
        $report->refresh();
        $this->assertNotNull($notification->read_at);
        $this->assertNull($notification->resolved_at);
        $this->assertSame(IssueReport::STATUS_SUBMITTED, $report->report_status);

        $this->get(route('notifications.index'))->assertOk();
        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($notification->fresh()->resolved_at);
        $this->assertDatabaseCount('in_app_notifications', 1);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $anotherPersonnel = $this->createUser(Role::PERSONNEL, 'another_personnel');
        $equipment = $this->createEquipment();
        $report = $this->createIssueReport($this->personnel, $equipment, 'Private report');

        $this->actingAs($this->personnel)->get(route('notifications.index'))->assertOk();
        $notification = InAppNotification::query()
            ->where('user_id', $this->personnel->id)
            ->where('source_id', $report->id)
            ->firstOrFail();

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
