<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $role = Role::where('name', Role::PERSONNEL)->firstOrFail();
        $user = User::create([
            'role_id' => $role->id,
            'username' => 'volunteer1',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->post('/login', [
            'username' => 'volunteer1',
            'password' => 'Secret@123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $role = Role::where('name', Role::PERSONNEL)->firstOrFail();
        User::create([
            'role_id' => $role->id,
            'username' => 'inactive_user',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_INACTIVE,
        ]);

        $response = $this->post('/login', [
            'username' => 'inactive_user',
            'password' => 'Secret@123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_tc01_personnel_cannot_access_officer_user_management(): void
    {
        $role = Role::where('name', Role::PERSONNEL)->firstOrFail();
        $personnel = User::create([
            'role_id' => $role->id,
            'username' => 'personnel1',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($personnel)
            ->get(route('officer.users.index'))
            ->assertForbidden();

        $this->actingAs($personnel)
            ->post(route('officer.users.store'), [
                'username' => 'hacker',
                'role_id' => $role->id,
                'password' => 'Secret@123',
                'password_confirmation' => 'Secret@123',
            ])
            ->assertForbidden();
    }

    public function test_officer_can_create_user_account(): void
    {
        $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
        $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();

        $officer = User::create([
            'role_id' => $officerRole->id,
            'username' => 'officer1',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($officer)->post(route('officer.users.store'), [
            'username' => 'new_volunteer',
            'email' => 'volunteer@example.com',
            'role_id' => $personnelRole->id,
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
        ]);

        $response->assertRedirect(route('officer.users.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'new_volunteer',
            'email' => 'volunteer@example.com',
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }
}
