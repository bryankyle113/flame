<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\Supply;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoreRecordsTest extends TestCase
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
            'username' => 'officer_test',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->personnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'personnel_test',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }

    public function test_officer_can_manage_equipment_vehicles_personnel_and_assignments(): void
    {
        $this->actingAs($this->officer)
            ->post(route('equipment.store'), [
                'asset_code' => 'EQ-001',
                'name' => 'SCBA Unit #1',
                'category' => 'Breathing Apparatus',
                'condition_status' => 'good',
                'availability_status' => 'available',
            ])
            ->assertRedirect(route('equipment.index'));

        $this->assertDatabaseHas('equipment', ['asset_code' => 'EQ-001']);

        $this->actingAs($this->officer)
            ->post(route('vehicles.store'), [
                'unit_code' => 'ENG-01',
                'name' => 'Fire Engine 1',
                'vehicle_type' => 'Pumper',
                'condition_status' => 'good',
                'availability_status' => 'available',
            ])
            ->assertRedirect(route('vehicles.index'));

        $this->assertDatabaseHas('vehicles', ['unit_code' => 'ENG-01']);

        $this->actingAs($this->officer)
            ->post(route('personnel.store'), [
                'full_name' => 'Juan Dela Cruz',
                'badge_number' => 'GFR-101',
                'availability_status' => 'available',
            ]);

        $person = Personnel::where('badge_number', 'GFR-101')->firstOrFail();

        $this->actingAs($this->officer)
            ->post(route('personnel.assignments.store', $person), [
                'title' => 'Engine 1 Crew',
                'assigned_at' => '2026-11-25',
            ])
            ->assertRedirect(route('personnel.show', $person));

        $this->assertDatabaseHas('assignments', [
            'personnel_id' => $person->id,
            'title' => 'Engine 1 Crew',
        ]);
    }

    public function test_personnel_can_view_records_but_cannot_create_or_modify(): void
    {
        $equipment = Equipment::create([
            'asset_code' => 'EQ-002',
            'name' => 'Fire Hose 50ft',
            'category' => 'Hose',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);

        $vehicle = Vehicle::create([
            'unit_code' => 'RES-01',
            'name' => 'Rescue Van',
            'vehicle_type' => 'Rescue',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);

        $this->actingAs($this->personnel)->get(route('equipment.index'))->assertOk();
        $this->actingAs($this->personnel)->get(route('equipment.show', $equipment))->assertOk();
        $this->actingAs($this->personnel)->get(route('vehicles.index'))->assertOk();
        $this->actingAs($this->personnel)->get(route('vehicles.show', $vehicle))->assertOk();
        $this->actingAs($this->personnel)->get(route('supplies.index'))->assertOk();

        $this->actingAs($this->personnel)->get(route('equipment.create'))->assertForbidden();
        $this->actingAs($this->personnel)->post(route('equipment.store'), [])->assertForbidden();
        $this->actingAs($this->personnel)->get(route('vehicles.create'))->assertForbidden();
        $this->actingAs($this->personnel)->get(route('personnel.create'))->assertForbidden();
        $this->actingAs($this->personnel)->get(route('supplies.create'))->assertForbidden();
    }

    public function test_supply_update_cannot_directly_overwrite_current_balance(): void
    {
        $supply = Supply::create([
            'name' => 'Gauze Pads',
            'unit' => 'boxes',
            'current_balance' => 15,
            'reorder_threshold' => 5,
        ]);

        $this->actingAs($this->officer)
            ->put(route('supplies.update', $supply), [
                'name' => 'Sterile Gauze Pads',
                'unit' => 'boxes',
                'current_balance' => 999,
                'reorder_threshold' => 5,
            ])
            ->assertRedirect(route('supplies.index'));

        $this->assertDatabaseHas('supplies', [
            'id' => $supply->id,
            'name' => 'Sterile Gauze Pads',
            'current_balance' => 15,
        ]);
    }
}
