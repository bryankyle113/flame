<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Personnel;
use App\Models\Supply;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['role', 'personnel']);

        $overdueInspections = Inspection::with(['equipment', 'vehicle'])
            ->whereNull('inspection_date')
            ->where('scheduled_date', '<', today())
            ->orderBy('scheduled_date')
            ->get();

        $lowStockSupplies = Supply::where('is_archived', false)
            ->whereColumn('current_balance', '<=', 'reorder_threshold')
            ->orderBy('current_balance')
            ->get();

        $pendingIssues = IssueReport::with(['equipment', 'vehicle', 'submitter'])
            ->whereIn('report_status', [IssueReport::STATUS_SUBMITTED, IssueReport::STATUS_UNDER_REVIEW])
            ->orderByDesc('submitted_at')
            ->get();

        $upcomingInspections = Inspection::with(['equipment', 'vehicle'])
            ->whereNull('inspection_date')
            ->whereBetween('scheduled_date', [today(), today()->addDays(7)])
            ->orderBy('scheduled_date')
            ->limit(5)
            ->get();

        $upcomingMaintenance = MaintenanceRecord::with(['equipment', 'vehicle'])
            ->whereIn('status', ['pending', 'scheduled', 'in_progress'])
            ->whereNotNull('scheduled_date')
            ->whereBetween('scheduled_date', [today(), today()->addDays(7)])
            ->orderBy('scheduled_date')
            ->limit(5)
            ->get();

        $stats = [
            'equipment_total' => Equipment::where('is_archived', false)->count(),
            'equipment_good' => Equipment::where('is_archived', false)->where('condition_status', 'good')->count(),
            'equipment_attention' => Equipment::where('is_archived', false)->where('condition_status', '!=', 'good')->count(),
            'personnel_total' => Personnel::where('is_active', true)->count(),
            'personnel_available' => Personnel::where('is_active', true)->whereIn('availability_status', ['available', 'on_duty'])->count(),
            'vehicles_total' => Vehicle::where('is_archived', false)->count(),
            'vehicles_available' => Vehicle::where('is_archived', false)->where('availability_status', 'available')->count(),
            'supplies_total' => Supply::where('is_archived', false)->count(),
            'supplies_low' => $lowStockSupplies->count(),
            'pending_issues' => $pendingIssues->count(),
            'overdue_inspections' => $overdueInspections->count(),
            'active_users' => User::where('account_status', User::STATUS_ACTIVE)->count(),
        ];

        $equipmentRatio = $stats['equipment_total'] > 0
            ? ($stats['equipment_good'] / $stats['equipment_total'])
            : 1;
        $vehicleRatio = $stats['vehicles_total'] > 0
            ? ($stats['vehicles_available'] / $stats['vehicles_total'])
            : 1;
        $stats['readiness_percent'] = (int) round((($equipmentRatio + $vehicleRatio) / 2) * 100);

        $alerts = collect();

        foreach ($overdueInspections->take(5) as $insp) {
            $alerts->push([
                'level' => 'danger',
                'icon' => 'bi-exclamation-triangle',
                'title' => 'Overdue Inspection: '.$insp->assetLabel(),
                'subtitle' => 'Scheduled for '.$insp->scheduled_date->format('M d, Y'),
                'url' => route('inspections.show', $insp),
            ]);
        }

        foreach ($lowStockSupplies->take(5) as $sup) {
            $alerts->push([
                'level' => 'warning',
                'icon' => 'bi-layers',
                'title' => 'Low Stock: '.$sup->name,
                'subtitle' => "Balance {$sup->current_balance} {$sup->unit} (threshold: {$sup->reorder_threshold})",
                'url' => route('supplies.show', $sup),
            ]);
        }

        foreach ($pendingIssues->take(5) as $issue) {
            $alerts->push([
                'level' => 'info',
                'icon' => 'bi-flag',
                'title' => 'Pending Issue: '.$issue->title,
                'subtitle' => $issue->assetLabel().' • '.$issue->submitted_at->diffForHumans(),
                'url' => route('issue-reports.show', $issue),
            ]);
        }

        if ($user->isOfficer()) {
            return view('dashboard.officer', compact(
                'user',
                'stats',
                'alerts',
                'upcomingInspections',
                'upcomingMaintenance'
            ));
        }

        $myReports = IssueReport::with(['equipment', 'vehicle'])
            ->where('submitted_by', $user->id)
            ->orderByDesc('submitted_at')
            ->limit(5)
            ->get();

        return view('dashboard.personnel', compact(
            'user',
            'stats',
            'alerts',
            'myReports',
            'upcomingInspections'
        ));
    }
}
