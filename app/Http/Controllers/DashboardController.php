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
use Illuminate\Support\Str;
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

        $stats['readiness_categories'] = [
            'equipment' => [
                'label' => 'Equipment',
                'available' => Equipment::where('is_archived', false)
                    ->where('condition_status', 'good')
                    ->where('availability_status', 'available')
                    ->count(),
                'total' => $stats['equipment_total'],
            ],
            'personnel' => [
                'label' => 'Personnel',
                'available' => $stats['personnel_available'],
                'total' => $stats['personnel_total'],
            ],
            'vehicles' => [
                'label' => 'Vehicles',
                'available' => $stats['vehicles_available'],
                'total' => $stats['vehicles_total'],
            ],
        ];

        $readinessCategoryRatios = [];
        foreach ($stats['readiness_categories'] as &$category) {
            $category['ratio'] = $category['total'] > 0
                ? $category['available'] / $category['total']
                : null;
            $category['percent'] = $category['ratio'] === null
                ? null
                : (int) round($category['ratio'] * 100);

            if ($category['ratio'] !== null) {
                $readinessCategoryRatios[] = $category['ratio'];
            }
        }
        unset($category);

        $stats['readiness_percent'] = $readinessCategoryRatios === []
            ? null
            : (int) round((array_sum($readinessCategoryRatios) / count($readinessCategoryRatios)) * 100);

        $alertGroups = collect([
            [
                'key' => 'overdue',
                'tab_label' => 'Overdue Inspections',
                'title' => 'Overdue inspections',
                'count' => $overdueInspections->count(),
                'view_url' => route('inspections.index', ['filter' => 'overdue']),
                'items' => $overdueInspections->take(3)->map(function (Inspection $inspection) {
                    $daysLate = (int) $inspection->scheduled_date->diffInDays(today());

                    return [
                        'title' => $inspection->equipment?->name ?? $inspection->vehicle?->name ?? 'Unknown asset',
                        'subtitle' => $inspection->equipment?->asset_code ?? $inspection->vehicle?->unit_code ?? '',
                        'status' => $daysLate.' '.Str::plural('day', $daysLate).' late',
                        'status_level' => 'urgent',
                        'url' => route('inspections.show', $inspection),
                    ];
                })->all(),
                'view_label' => $overdueInspections->isEmpty()
                    ? 'View inspections'
                    : 'View all '.$overdueInspections->count().' '.Str::plural('inspection', $overdueInspections->count()),
            ],
            [
                'key' => 'low_stock',
                'tab_label' => 'Low Stock',
                'title' => 'Low-stock supplies',
                'count' => $lowStockSupplies->count(),
                'view_url' => route('supplies.index'),
                'items' => $lowStockSupplies->take(3)->map(fn (Supply $supply) => [
                    'title' => $supply->name,
                    'subtitle' => "{$supply->current_balance} {$supply->unit} on hand · min {$supply->reorder_threshold}",
                    'status' => 'Low stock',
                    'status_level' => 'attention',
                    'url' => route('supplies.show', $supply),
                ])->all(),
                'view_label' => $lowStockSupplies->isEmpty()
                    ? 'View supplies'
                    : 'View all '.$lowStockSupplies->count().' '.Str::plural('supply', $lowStockSupplies->count()),
            ],
            [
                'key' => 'issues',
                'tab_label' => 'Issue Reports',
                'title' => 'Pending issue reports',
                'count' => $pendingIssues->count(),
                'view_url' => route('issue-reports.index'),
                'items' => $pendingIssues->take(3)->map(fn (IssueReport $issue) => [
                    'title' => $issue->title,
                    'subtitle' => implode(' · ', array_filter([
                        $issue->equipment?->name ?? $issue->vehicle?->name,
                        $issue->equipment?->asset_code ?? $issue->vehicle?->unit_code,
                    ])),
                    'status' => IssueReport::STATUSES[$issue->report_status] ?? $issue->report_status,
                    'status_level' => match ($issue->report_status) {
                        IssueReport::STATUS_SUBMITTED => 'attention',
                        IssueReport::STATUS_UNDER_REVIEW => 'info',
                        default => 'neutral',
                    },
                    'url' => route('issue-reports.show', $issue),
                ])->all(),
                'view_label' => $pendingIssues->isEmpty()
                    ? 'View issue reports'
                    : 'View all '.$pendingIssues->count().' '.Str::plural('report', $pendingIssues->count()),
            ],
        ])->sortBy(fn (array $group) => array_search($group['key'], ['overdue', 'issues', 'low_stock'], true))->values();

        $upcomingSchedule = $upcomingInspections->map(fn (Inspection $inspection) => [
            'scheduled_date' => $inspection->scheduled_date,
            'category' => 'inspections',
            'type' => 'Inspection',
            'title' => $inspection->equipment?->name ?? $inspection->vehicle?->name ?? 'Unknown asset',
            'subtitle' => $inspection->equipment?->asset_code ?? $inspection->vehicle?->unit_code ?? '',
            'status' => null,
            'url' => route('inspections.show', $inspection),
        ]);

        if ($user->isOfficer()) {
            $upcomingSchedule = $upcomingSchedule->concat($upcomingMaintenance->map(fn (MaintenanceRecord $maintenance) => [
                'scheduled_date' => $maintenance->scheduled_date,
                'category' => 'maintenance',
                'type' => 'Maintenance',
                'title' => $maintenance->equipment?->name ?? $maintenance->vehicle?->name ?? 'Unknown asset',
                'subtitle' => implode(' · ', array_filter([
                    $maintenance->equipment?->asset_code ?? $maintenance->vehicle?->unit_code,
                    MaintenanceRecord::TYPES[$maintenance->maintenance_type] ?? ucfirst($maintenance->maintenance_type),
                ])),
                'status' => MaintenanceRecord::STATUSES[$maintenance->status] ?? ucfirst(str_replace('_', ' ', $maintenance->status)),
                'status_level' => match ($maintenance->status) {
                    'pending' => 'attention',
                    'scheduled' => 'scheduled',
                    'in_progress' => 'info',
                    default => 'neutral',
                },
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
