<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Personnel;
use App\Models\Supply;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    private const RESULT_LIMIT = 8;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');

        if ($search === '') {
            return view('search.index', [
                'search' => '',
                'groups' => [],
                'hasSearched' => false,
            ]);
        }

        $like = "%{$search}%";
        $numericId = ctype_digit($search) ? (int) $search : null;

        $equipment = Equipment::query()
            ->where('is_archived', false)
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('asset_code', $like, caseSensitive: false)
                    ->orWhereLike('name', $like, caseSensitive: false)
                    ->orWhereLike('category', $like, caseSensitive: false)
                    ->orWhereLike('serial_number', $like, caseSensitive: false);
            })
            ->orderBy('name')
            ->limit(self::RESULT_LIMIT)
            ->get()
            ->map(fn (Equipment $item) => [
                'title' => "{$item->asset_code} — {$item->name}",
                'detail' => $item->category,
                'status' => Equipment::CONDITIONS[$item->condition_status] ?? $item->condition_status,
                'url' => route('equipment.show', $item),
            ]);

        $vehicles = Vehicle::query()
            ->where('is_archived', false)
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('unit_code', $like, caseSensitive: false)
                    ->orWhereLike('name', $like, caseSensitive: false)
                    ->orWhereLike('plate_number', $like, caseSensitive: false)
                    ->orWhereLike('vehicle_type', $like, caseSensitive: false);
            })
            ->orderBy('name')
            ->limit(self::RESULT_LIMIT)
            ->get()
            ->map(fn (Vehicle $item) => [
                'title' => "{$item->unit_code} — {$item->name}",
                'detail' => $item->vehicle_type,
                'status' => Vehicle::CONDITIONS[$item->condition_status] ?? $item->condition_status,
                'url' => route('vehicles.show', $item),
            ]);

        $supplies = Supply::query()
            ->where('is_archived', false)
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('name', $like, caseSensitive: false)
                    ->orWhereLike('category', $like, caseSensitive: false);
            })
            ->orderBy('name')
            ->limit(self::RESULT_LIMIT)
            ->get()
            ->map(fn (Supply $item) => [
                'title' => $item->name,
                'detail' => trim(($item->category ? "{$item->category} · " : '')."{$item->current_balance} {$item->unit} on hand"),
                'status' => $item->isLowStock() ? 'Low stock' : null,
                'url' => route('supplies.show', $item),
            ]);

        $personnel = Personnel::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($like) {
                $query->whereLike('full_name', $like, caseSensitive: false)
                    ->orWhereLike('badge_number', $like, caseSensitive: false)
                    ->orWhereLike('rank_or_position', $like, caseSensitive: false);
            })
            ->orderBy('full_name')
            ->limit(self::RESULT_LIMIT)
            ->get()
            ->map(fn (Personnel $item) => [
                'title' => $item->full_name,
                'detail' => trim(implode(' · ', array_filter([$item->badge_number, $item->rank_or_position]))),
                'status' => Personnel::AVAILABILITIES[$item->availability_status] ?? $item->availability_status,
                'url' => route('personnel.show', $item),
            ]);

        $inspections = Inspection::query()
            ->with(['equipment', 'vehicle'])
            ->where(function (Builder $query) use ($like, $numericId) {
                $query->whereLike('remarks', $like, caseSensitive: false)
                    ->orWhereLike('result', $like, caseSensitive: false)
                    ->orWhereLike('scheduled_date', $like, caseSensitive: false)
                    ->orWhereLike('inspection_date', $like, caseSensitive: false);

                if ($numericId !== null) {
                    $query->orWhereKey($numericId);
                }

                $this->orWhereAssetMatches($query, 'equipment', 'asset_code', $like);
                $this->orWhereAssetMatches($query, 'vehicle', 'unit_code', $like);
            })
            ->orderByDesc('scheduled_date')
            ->limit(self::RESULT_LIMIT)
            ->get()
            ->map(fn (Inspection $item) => [
                'title' => $item->assetLabel(),
                'detail' => 'Scheduled '.$item->scheduled_date->format('M d, Y'),
                'status' => $item->result
                    ? (Inspection::RESULTS[$item->result] ?? $item->result)
                    : ($item->isOverdue() ? 'Overdue' : 'Pending'),
                'url' => route('inspections.show', $item),
            ]);

        $maintenance = MaintenanceRecord::query()
            ->with(['equipment', 'vehicle'])
            ->where(function (Builder $query) use ($like, $numericId) {
                $query->whereLike('maintenance_type', $like, caseSensitive: false)
                    ->orWhereLike('status', $like, caseSensitive: false)
                    ->orWhereLike('work_details', $like, caseSensitive: false)
                    ->orWhereLike('scheduled_date', $like, caseSensitive: false);

                if ($numericId !== null) {
                    $query->orWhereKey($numericId);
                }

                $this->orWhereAssetMatches($query, 'equipment', 'asset_code', $like);
                $this->orWhereAssetMatches($query, 'vehicle', 'unit_code', $like);
            })
            ->orderByDesc('created_at')
            ->limit(self::RESULT_LIMIT)
            ->get()
            ->map(fn (MaintenanceRecord $item) => [
                'title' => $item->assetLabel(),
                'detail' => MaintenanceRecord::TYPES[$item->maintenance_type] ?? $item->maintenance_type,
                'status' => MaintenanceRecord::STATUSES[$item->status] ?? $item->status,
                'url' => route('maintenance.show', $item),
            ]);

        $issueReports = IssueReport::query()
            ->with(['equipment', 'vehicle'])
            ->when(! $request->user()->isOfficer(), fn (Builder $query) => $query->where('submitted_by', $request->user()->id))
            ->where(function (Builder $query) use ($like, $numericId) {
                $query->whereLike('title', $like, caseSensitive: false)
                    ->orWhereLike('description', $like, caseSensitive: false)
                    ->orWhereLike('report_status', $like, caseSensitive: false);

                if ($numericId !== null) {
                    $query->orWhereKey($numericId);
                }

                $this->orWhereAssetMatches($query, 'equipment', 'asset_code', $like);
                $this->orWhereAssetMatches($query, 'vehicle', 'unit_code', $like);
            })
            ->orderByDesc('submitted_at')
            ->limit(self::RESULT_LIMIT)
            ->get()
            ->map(fn (IssueReport $item) => [
                'title' => $item->title,
                'detail' => $item->assetLabel(),
                'status' => IssueReport::STATUSES[$item->report_status] ?? $item->report_status,
                'url' => route('issue-reports.show', $item),
            ]);

        return view('search.index', [
            'search' => $search,
            'hasSearched' => true,
            'resultLimit' => self::RESULT_LIMIT,
            'groups' => [
                ['label' => 'Equipment', 'icon' => 'bi-tools', 'items' => $equipment],
                ['label' => 'Vehicles', 'icon' => 'bi-truck-front', 'items' => $vehicles],
                ['label' => 'Supplies', 'icon' => 'bi-box-seam', 'items' => $supplies],
                ['label' => 'Personnel', 'icon' => 'bi-people', 'items' => $personnel],
                ['label' => 'Inspections', 'icon' => 'bi-clipboard-check', 'items' => $inspections],
                ['label' => 'Maintenance', 'icon' => 'bi-wrench-adjustable', 'items' => $maintenance],
                ['label' => 'Issue Reports', 'icon' => 'bi-exclamation-triangle', 'items' => $issueReports],
            ],
        ]);
    }

    private function orWhereAssetMatches(Builder $query, string $relation, string $codeColumn, string $like): void
    {
        $query->orWhereHas($relation, fn (Builder $asset) => $asset
            ->whereLike($codeColumn, $like, caseSensitive: false)
            ->orWhereLike('name', $like, caseSensitive: false));
    }
}
