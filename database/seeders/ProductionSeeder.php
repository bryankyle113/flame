<?php

namespace Database\Seeders;

use App\Models\Personnel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $username = trim((string) config('flame.initial_officer.username'));
        $password = (string) config('flame.initial_officer.password');

        if ($username !== '' && $password !== '') {
            $officerRole = Role::where('name', Role::OFFICER)->firstOrFail();

            $personnel = Personnel::firstOrCreate(
                ['badge_number' => (string) config('flame.initial_officer.badge_number')],
                [
                    'full_name' => (string) config('flame.initial_officer.name'),
                    'rank_or_position' => 'Brigade Officer',
                    'availability_status' => 'available',
                    'is_active' => true,
                ]
            );

            // firstOrCreate keeps the password that was set on the first deploy,
            // even if the environment variable is changed later.
            User::firstOrCreate(
                ['username' => $username],
                [
                    'personnel_id' => $personnel->id,
                    'role_id' => $officerRole->id,
                    'password' => Hash::make($password),
                    'account_status' => User::STATUS_ACTIVE,
                ]
            );
        }

        if (config('flame.seed_demo_data')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
