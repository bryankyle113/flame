<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\Role;
use App\Models\Supply;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryAndAlertsTest extends TestCase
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
            'username' => 'officer_inv',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->personnel = User::create([
            'role_id' => $personnelRole->id,
            'username' => 'personnel_inv',
            'password' => Hash::make('Secret@123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }

    public function test_tc06_stock_out_greater_than_balance_is_rejected(): void
    {
        $supply = Supply::create([
            'name' => 'AFFF Foam Concentrate',
            'unit' => 'liters',
            'current_balance' => 10,
            'reorder_threshold' => 5,
        ]);

        $this->actingAs($this->officer)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_out',
                'quantity' => 15,
                'transaction_date' => '2026-11-25',
                'reference_or_remarks' => 'Attempted overdraw',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(10, $supply->fresh()->current_balance);
        $this->assertDatabaseCount('supply_transactions', 0);
    }

    public function test_empty_ledger_summaries_show_no_movement_instead_of_zero_deltas(): void
    {
        $this->actingAs($this->officer)
            ->get(route('supplies.transactions'))
            ->assertOk()
            ->assertSeeText('No movement')
            ->assertDontSeeText('+0')
            ->assertDontSeeText('-0');
    }

    public function test_stock_in_and_valid_stock_out_update_balance_and_create_ledger_records(): void
    {
        $supply = Supply::create([
            'name' => 'Nitrile Gloves',
            'unit' => 'boxes',
            'current_balance' => 10,
            'reorder_threshold' => 5,
        ]);

        $this->actingAs($this->officer)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_in',
                'quantity' => 5,
                'transaction_date' => '2026-11-25',
                'reference_or_remarks' => 'Restock batch',
            ])
            ->assertRedirect(route('supplies.show', $supply));

        $this->assertSame(15, $supply->fresh()->current_balance);

        $this->actingAs($this->officer)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_out',
                'quantity' => 11,
                'transaction_date' => '2026-11-25',
                'reference_or_remarks' => 'Drill distribution',
            ])
            ->assertRedirect(route('supplies.show', $supply));

        $this->assertSame(4, $supply->fresh()->current_balance);
        $this->assertDatabaseCount('supply_transactions', 2);

        // Personnel can record operational stock transactions
        $this->actingAs($this->personnel)
            ->post(route('supplies.transactions.store', $supply), [
                'transaction_type' => 'stock_in',
                'quantity' => 1,
                'transaction_date' => '2026-11-25',
            ])
            ->assertRedirect(route('supplies.show', $supply));

        $this->assertSame(5, $supply->fresh()->current_balance);
    }

    public function test_tc07_dashboard_displays_low_stock_and_overdue_inspection_alerts(): void
    {
        Supply::create([
            'name' => 'Medical Bandages',
            'unit' => 'packs',
            'current_balance' => 3,
            'reorder_threshold' => 5,
        ]);

        $eq = Equipment::create([
            'asset_code' => 'EQ-LAD-01',
            'name' => 'Extension Ladder',
            'category' => 'Rescue',
            'condition_status' => 'good',
            'availability_status' => 'available',
        ]);

        Inspection::create([
            'equipment_id' => $eq->id,
            'scheduled_date' => now()->subDays(2)->format('Y-m-d'),
            'recorded_by' => $this->officer->id,
        ]);

        $response = $this->actingAs($this->officer)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Low Stock: Medical Bandages');
        $response->assertSee('Overdue Inspection:');
    }
}
