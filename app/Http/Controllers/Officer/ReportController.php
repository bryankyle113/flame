<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Supply;
use App\Models\SupplyTransaction;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $from = (string) $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to = (string) $request->query('to', now()->format('Y-m-d'));

        $equipmentSummary = [
            'total' => Equipment::where('is_archived', false)->count(),
            'good' => Equipment::where('is_archived', false)->where('condition_status', 'good')->count(),
            'needs_repair' => Equipment::where('is_archived', false)->where('condition_status', 'needs_repair')->count(),
            'damaged' => Equipment::where('is_archived', false)->where('condition_status', 'damaged')->count(),
        ];

        $vehicleSummary = [
            'total' => Vehicle::where('is_archived', false)->count(),
            'good' => Vehicle::where('is_archived', false)->where('condition_status', 'good')->count(),
            'needs_repair' => Vehicle::where('is_archived', false)->where('condition_status', 'needs_repair')->count(),
            'damaged' => Vehicle::where('is_archived', false)->where('condition_status', 'damaged')->count(),
        ];

        $issueSummary = IssueReport::query()
            ->when($from !== '', fn ($q) => $q->whereDate('submitted_at', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('submitted_at', '<=', $to))
            ->selectRaw('report_status, COUNT(*) as total')
            ->groupBy('report_status')
            ->pluck('total', 'report_status')
            ->toArray();

        $inspectionSummary = [
            'completed' => Inspection::whereNotNull('inspection_date')
                ->when($from !== '', fn ($q) => $q->whereDate('inspection_date', '>=', $from))
                ->when($to !== '', fn ($q) => $q->whereDate('inspection_date', '<=', $to))
                ->count(),
            'overdue' => Inspection::whereNull('inspection_date')
                ->where('scheduled_date', '<', today())
                ->count(),
            'upcoming' => Inspection::whereNull('inspection_date')
                ->where('scheduled_date', '>=', today())
                ->count(),
        ];

        $maintenanceSummary = MaintenanceRecord::query()
            ->when($from !== '', fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $supplyConsumption = Supply::where('is_archived', false)
            ->orderBy('name')
            ->get()
            ->map(function (Supply $supply) use ($from, $to) {
                $in = SupplyTransaction::where('supply_id', $supply->id)
                    ->where('transaction_type', SupplyTransaction::TYPE_IN)
                    ->when($from !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $from))
                    ->when($to !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $to))
                    ->sum('quantity');

                $out = SupplyTransaction::where('supply_id', $supply->id)
                    ->where('transaction_type', SupplyTransaction::TYPE_OUT)
                    ->when($from !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $from))
                    ->when($to !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $to))
                    ->sum('quantity');

                return [
                    'supply' => $supply,
                    'stock_in' => (int) $in,
                    'stock_out' => (int) $out,
                ];
            });

        return view('officer.reports.index', compact(
            'from',
            'to',
            'equipmentSummary',
            'vehicleSummary',
            'issueSummary',
            'inspectionSummary',
            'maintenanceSummary',
            'supplyConsumption'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');
        $type = (string) $request->query('type', 'supplies');

        $filename = "flame-{$type}-report-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($type, $from, $to) {
            $out = fopen('php://output', 'w');

            if ($type === 'equipment') {
                fputcsv($out, ['Asset Code', 'Name', 'Category', 'Condition', 'Availability', 'Next Inspection Due']);
                Equipment::where('is_archived', false)->orderBy('name')->each(function (Equipment $eq) use ($out) {
                    fputcsv($out, [
                        $eq->asset_code,
                        $eq->name,
                        $eq->category,
                        $eq->condition_status,
                        $eq->availability_status,
                        $eq->next_inspection_due?->format('Y-m-d') ?? '',
                    ]);
                });
            } else {
                fputcsv($out, ['Supply', 'Category', 'Unit', 'Current Balance', 'Reorder Threshold', 'Stock In', 'Stock Out']);
                Supply::where('is_archived', false)->orderBy('name')->each(function (Supply $s) use ($out, $from, $to) {
                    $in = SupplyTransaction::where('supply_id', $s->id)
                        ->where('transaction_type', SupplyTransaction::TYPE_IN)
                        ->when($from !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $from))
                        ->when($to !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $to))
                        ->sum('quantity');

                    $outQty = SupplyTransaction::where('supply_id', $s->id)
                        ->where('transaction_type', SupplyTransaction::TYPE_OUT)
                        ->when($from !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $from))
                        ->when($to !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $to))
                        ->sum('quantity');

                    fputcsv($out, [
                        $s->name,
                        $s->category ?? '',
                        $s->unit,
                        $s->current_balance,
                        $s->reorder_threshold,
                        (int) $in,
                        (int) $outQty,
                    ]);
                });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
