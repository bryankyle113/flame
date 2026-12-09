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
use App\Services\ReminderNotificationSync;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReminderNotificationSync $reminders): View
    {
        $user = $request->user()->load(['role', 'personnel']);
        $reminders->sync($user);

        $overdueInspections = Inspection::with(['equipment', 'vehicle'])
            ->whereNull('inspection_date')
            ->where('scheduled_date', '<', today())
            ->orderBy('scheduled_date')
            ->get();

        $lowStockSupplies = Supply::where('is_archived', false)
            ->whereColumn('current_balance', '<=', 'reorder_threshold')
            ->orderBy('current_balance')
            ->get();

        $pendingIssuesQuery = IssueReport::with(['equipment', 'vehicle', 'submitter'])
            ->whereIn('report_status', [IssueReport::STATUS_SUBMITTED, IssueReport::STATUS_UNDER_REVIEW]);

        if (! $user->isOfficer()) {
            $pendingIssuesQuery->where('submitted_by', $user->id);
        }

        $pendingIssues = $pendingIssuesQuery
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

        $alertGroups = collect([
            [
                'title' => 'Overdue inspections',
                'level' => 'danger',
                'icon' => 'bi-calendar-x',
                'count' => $overdueInspections->count(),
                'view_url' => route('inspections.index', ['filter' => 'pending']),
                'items' => $overdueInspections->take(3)->map(fn (Inspection $inspection) => [
                    'title' => $inspection->assetLabel(),
                    'subtitle' => 'Scheduled for '.$inspection->scheduled_date->format('M d, Y'),
                    'url' => route('inspections.show', $inspection),
                ])->all(),
            ],
            [
                'title' => 'Low-stock supplies',
                'level' => 'warning',
                'icon' => 'bi-layers',
                'count' => $lowStockSupplies->count(),
                'view_url' => route('supplies.index'),
                'items' => $lowStockSupplies->take(3)->map(fn (Supply $supply) => [
                    'title' => $supply->name,
                    'subtitle' => "Balance {$supply->current_balance} {$supply->unit} (threshold: {$supply->reorder_threshold})",
                    'url' => route('supplies.show', $supply),
                ])->all(),
            ],
            [
                'title' => 'Pending issue reports',
                'level' => 'info',
                'icon' => 'bi-flag',
                'count' => $pendingIssues->count(),
                'view_url' => route('issue-reports.index'),
                'items' => $pendingIssues->take(3)->map(fn (IssueReport $issue) => [
                    'title' => $issue->title,
                    'subtitle' => $issue->assetLabel().' • '.$issue->submitted_at->diffForHumans(),
                    'url' => route('issue-reports.show', $issue),
                ])->all(),
            ],
        ])->filter(fn (array $group) => $group['count'] > 0)->values();

        $upcomingSchedule = $upcomingInspections->map(fn (Inspection $inspection) => [
            'scheduled_date' => $inspection->scheduled_date,
            'type' => 'Inspection',
            'title' => $inspection->assetLabel(),
            'subtitle' => 'Scheduled inspection',
            'url' => route('inspections.show', $inspection),
        ]);

        if ($user->isOfficer()) {
            $upcomingSchedule = $upcomingSchedule->concat($upcomingMaintenance->map(fn (MaintenanceRecord $maintenance) => [
                'scheduled_date' => $maintenance->scheduled_date,
                'type' => 'Maintenance',
                'title' => $maintenance->assetLabel(),
                'subtitle' => ucfirst($maintenance->maintenance_type).' • '.ucfirst(str_replace('_', ' ', $maintenance->status)),
                'url' => route('maintenance.show', $maintenance),
            ]));
        }

        $upcomingSchedule = $upcomingSchedule
            ->sortBy(fn (array $item) => $item['scheduled_date']->format('Y-m-d').'|'.$item['title'])
            ->groupBy(fn (array $item) => $item['scheduled_date']->format('Y-m-d'));

        if ($user->isOfficer()) {
            return view('dashboard.officer', compact(
                'user',
                'stats',
                'alertGroups',
                'upcomingSchedule'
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
            'alertGroups',
            'myReports',
            'upcomingSchedule'
        ));
    }
}
