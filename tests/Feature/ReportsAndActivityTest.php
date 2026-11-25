<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Supply;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportsAndActivityTest extends TestCase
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
            'username' => 'officer_rep',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->personnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'personnel_rep',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }

    public function test_officer_can_view_reports_export_csv_and_view_activity_logs(): void
    {
        Supply::create([
            'name' => 'Test Foam',
            'unit' => 'liters',
            'current_balance' => 20,
            'reorder_threshold' => 5,
        ]);

        ActivityLog::record('test.action', 'Sample audit log entry.', $this->officer->id);

        $this->actingAs($this->officer)
            ->get(route('officer.reports.index'))
            ->assertOk()
            ->assertSee('Test Foam');

        $csv = $this->actingAs($this->officer)
            ->get(route('officer.reports.export', ['type' => 'supplies']));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));

        $this->actingAs($this->officer)
            ->get(route('officer.activity-logs.index'))
            ->assertOk()
            ->assertSee('Sample audit log entry.');
    }

    public function test_personnel_cannot_access_officer_reports_or_activity_logs(): void
    {
        $this->actingAs($this->personnel)->get(route('officer.reports.index'))->assertForbidden();
        $this->actingAs($this->personnel)->get(route('officer.reports.export'))->assertForbidden();
        $this->actingAs($this->personnel)->get(route('officer.activity-logs.index'))->assertForbidden();
    }
}
