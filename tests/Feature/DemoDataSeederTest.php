<?php

namespace Tests\Feature;

use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\SupplyTransaction;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseeding_on_a_later_day_does_not_duplicate_demo_records(): void
    {
        try {
            Carbon::setTestNow('2026-01-05 12:00:00');
            $this->seed(DemoDataSeeder::class);

            $firstCounts = [
                Inspection::count(),
                IssueReport::count(),
                MaintenanceRecord::count(),
                SupplyTransaction::count(),
            ];

            Carbon::setTestNow('2026-01-12 12:00:00');
            $this->seed(DemoDataSeeder::class);

            $this->assertSame($firstCounts, [
                Inspection::count(),
                IssueReport::count(),
                MaintenanceRecord::count(),
                SupplyTransaction::count(),
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
