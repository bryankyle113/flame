<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InAppNotificationMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_event_migration_preserves_legacy_history_and_marks_it_read(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);
        $this->seed(RoleSeeder::class);

        $officerRole = Role::query()->where('name', Role::OFFICER)->firstOrFail();
        $user = User::create([
            'role_id' => $officerRole->id,
            'username' => 'migration_notification_officer',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);
        $resolvedAt = now()->subDay()->format('Y-m-d H:i:s');
        $notificationId = DB::table('in_app_notifications')->insertGetId([
            'user_id' => $user->id,
            'category' => 'overdue_inspection',
            'source_type' => 'inspection',
            'source_id' => 42,
            'title' => 'Overdue inspection',
            'message' => 'Historic reminder.',
            'action_url' => '/inspections/42',
            'read_at' => null,
            'resolved_at' => $resolvedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('migrate')->assertExitCode(0);

        $notification = DB::table('in_app_notifications')->find($notificationId);
        $this->assertNotNull($notification);
        $this->assertNotNull($notification->read_at);
        $this->assertSame('legacy', $notification->event_key);
        $this->assertSame('overdue_inspection', $notification->category);
        $this->assertSame($resolvedAt, $notification->resolved_at);
        $this->assertDatabaseCount('in_app_notifications', 1);
    }
}
