<?php

namespace Database\Seeders;

use App\Models\Personnel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        if (app()->environment('local', 'testing')) {
            $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();
            $personnelRole = Role::where('name', Role::PERSONNEL)->firstOrFail();

            $officerPerson = Personnel::firstOrCreate(
                ['badge_number' => 'GFR-001'],
                [
                    'full_name' => 'Demo Brigade Officer',
                    'rank_or_position' => 'Duty Officer',
                    'availability_status' => 'available',
                    'is_active' => true,
                ]
            );

            User::firstOrCreate(
                ['username' => 'officer'],
                [
                    'personnel_id' => $officerPerson->id,
                    'role_id' => $officerRole->id,
                    'password' => Hash::make('Officer@1234'),
                    'account_status' => User::STATUS_ACTIVE,
                ]
            );

            $volunteerPerson = Personnel::firstOrCreate(
                ['badge_number' => 'GFR-002'],
                [
                    'full_name' => 'Demo Volunteer Personnel',
                    'rank_or_position' => 'Fire & Rescue Volunteer',
                    'availability_status' => 'available',
                    'is_active' => true,
                ]
            );

            User::firstOrCreate(
                ['username' => 'personnel'],
                [
                    'personnel_id' => $volunteerPerson->id,
                    'role_id' => $personnelRole->id,
                    'password' => Hash::make('Personnel@1234'),
                    'account_status' => User::STATUS_ACTIVE,
                ]
            );
        }

        if (app()->environment('local', 'testing')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
