<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Vehicle;
use App\Services\EventNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceRecordController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $type = (string) $request->query('type', '');

        $records = MaintenanceRecord::query()
            ->with(['equipment', 'vehicle', 'issueReport', 'recorder'])
            ->when(array_key_exists($status, MaintenanceRecord::STATUSES), fn ($q) => $q->where('status', $status))
            ->when(array_key_exists($type, MaintenanceRecord::TYPES), fn ($q) => $q->where('maintenance_type', $type))
            ->orderByRaw("CASE status
                WHEN 'in_progress' THEN 0
                WHEN 'pending' THEN 1
                WHEN 'scheduled' THEN 2
                WHEN 'completed' THEN 3
                WHEN 'cancelled' THEN 3
                ELSE 4
            END")
            ->orderByRaw("CASE
                WHEN status IN ('in_progress', 'pending', 'scheduled') AND scheduled_date IS NULL THEN 1
                ELSE 0
            END")
            ->orderByRaw("CASE
                WHEN status IN ('in_progress', 'pending', 'scheduled') THEN scheduled_date
                ELSE NULL
            END")
            ->orderByRaw('COALESCE(completed_at, updated_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('maintenance.index', compact('records', 'status', 'type'));
    }

    public function create(Request $request): View
    {
        $equipmentList = Equipment::where('is_archived', false)->orderBy('name')->get();
        $vehicleList = Vehicle::where('is_archived', false)->orderBy('name')->get();

        $issueReport = null;
        if ($request->filled('issue_report_id')) {
            $issueReport = IssueReport::with(['equipment', 'vehicle'])->find($request->integer('issue_report_id'));
        }

        return view('maintenance.create', compact('equipmentList', 'vehicleList', 'issueReport'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_type' => ['required', Rule::in(['equipment', 'vehicle'])],
            'equipment_id' => ['nullable', 'required_if:asset_type,equipment', 'integer', Rule::exists('equipment', 'id')],
            'vehicle_id' => ['nullable', 'required_if:asset_type,vehicle', 'integer', Rule::exists('vehicles', 'id')],
            'issue_report_id' => ['nullable', 'integer', Rule::exists('issue_reports', 'id')],
            'maintenance_type' => ['required', Rule::in(array_keys(MaintenanceRecord::TYPES))],
            'scheduled_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['pending', 'scheduled', 'in_progress'])],
            'work_details' => ['required', 'string', 'max:3000'],
        ]);

        $record = MaintenanceRecord::create([
            'equipment_id' => $validated['asset_type'] === 'equipment' ? $validated['equipment_id'] : null,
            'vehicle_id' => $validated['asset_type'] === 'vehicle' ? $validated['vehicle_id'] : null,
            'issue_report_id' => $validated['issue_report_id'] ?? null,
            'maintenance_type' => $validated['maintenance_type'],
            'scheduled_date' => $validated['scheduled_date'] ?? null,
            'status' => $validated['status'],
            'started_at' => $validated['status'] === 'in_progress' ? now() : null,
            'work_details' => $validated['work_details'],
            'recorded_by' => $request->user()->id,
        ]);

        ActivityLog::record(
            'maintenance.created',
            "Created {$record->maintenance_type} maintenance #{$record->id}.",
            $request->user()->id,
            MaintenanceRecord::class,
            $record->id
        );

        return redirect()
            ->route('maintenance.show', $record)
            ->with('status', 'Maintenance record created.');
    }

    public function show(MaintenanceRecord $maintenance): View
    {
        $maintenance->load(['equipment', 'vehicle', 'issueReport', 'recorder']);

        return view('maintenance.show', compact('maintenance'));
    }

    public function updateStatus(
        Request $request,
        MaintenanceRecord $maintenance,
        EventNotificationService $notifications
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(MaintenanceRecord::STATUSES))],
            'work_details' => ['required', 'string', 'max:3000'],
            'asset_condition' => ['nullable', Rule::in(array_keys(Equipment::CONDITIONS))],
            'asset_availability' => ['nullable', Rule::in(array_keys(Equipment::AVAILABILITIES))],
        ]);

        $previousStatus = $maintenance->status;

        DB::transaction(function () use ($request, $maintenance, $validated, $previousStatus, $notifications) {
            $updates = [
                'status' => $validated['status'],
                'work_details' => $validated['work_details'],
            ];

            if ($validated['status'] === 'in_progress' && ! $maintenance->started_at) {
                $updates['started_at'] = now();
            }

            if ($validated['status'] === 'completed' && ! $maintenance->completed_at) {
                $updates['completed_at'] = now();
            }

            $maintenance->update($updates);

            if ($previousStatus !== $maintenance->status) {
                $notifications->maintenanceStatusChanged(
                    $maintenance,
                    $previousStatus,
                    $request->user()
                );
            }

            $asset = $maintenance->equipment ?? $maintenance->vehicle;
            if ($asset) {
                $assetUpdates = [];
                if (! empty($validated['asset_condition'])) {
                    $assetUpdates['condition_status'] = $validated['asset_condition'];
                }
                if (! empty($validated['asset_availability'])) {
                    $assetUpdates['availability_status'] = $validated['asset_availability'];
                }
                if ($assetUpdates !== []) {
                    $asset->update($assetUpdates);
                }
            }

            ActivityLog::record(
                'maintenance.updated',
                "Updated maintenance #{$maintenance->id} status to '{$validated['status']}'.",
                $request->user()->id,
                MaintenanceRecord::class,
                $maintenance->id
            );
        });

        return redirect()
            ->route('maintenance.show', $maintenance)
            ->with('status', 'Maintenance record updated.');
    }
}
