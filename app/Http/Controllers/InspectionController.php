<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InspectionController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'needs_attention');
        $filter = in_array($filter, ['needs_attention', 'scheduled', 'recently_completed', 'all'], true)
            ? $filter
            : 'needs_attention';

        $inspections = Inspection::query()
            ->with(['equipment', 'vehicle', 'recorder.personnel'])
            ->when($filter === 'needs_attention', fn ($q) => $q->where(function ($sub) {
                $sub->where(function ($overdue) {
                    $overdue->whereNull('inspection_date')
                        ->where('scheduled_date', '<', today());
                })->orWhere(function ($completed) {
                    $completed->whereNotNull('inspection_date')
                        ->whereIn('result', ['needs_attention', 'failed']);
                });
            }))
            ->when($filter === 'scheduled', fn ($q) => $q->whereNull('inspection_date')
                ->where('scheduled_date', '>=', today()))
            ->when($filter === 'recently_completed', fn ($q) => $q
                ->whereNotNull('inspection_date')
                ->orderByDesc('inspection_date'))
            ->when($filter !== 'recently_completed', fn ($q) => $q->orderBy('scheduled_date'))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('inspections.index', compact('inspections', 'filter'));
    }

    public function create(Request $request): View
    {
        $equipmentList = Equipment::where('is_archived', false)->orderBy('name')->get();
        $vehicleList = Vehicle::where('is_archived', false)->orderBy('name')->get();
        $preselectedType = (string) $request->query('asset_type', 'equipment');
        $preselectedId = $request->query('asset_id');

        return view('inspections.create', compact(
            'equipmentList',
            'vehicleList',
            'preselectedType',
            'preselectedId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_type' => ['required', Rule::in(['equipment', 'vehicle'])],
            'equipment_id' => ['nullable', 'required_if:asset_type,equipment', 'integer', Rule::exists('equipment', 'id')],
            'vehicle_id' => ['nullable', 'required_if:asset_type,vehicle', 'integer', Rule::exists('vehicles', 'id')],
            'scheduled_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $inspection = Inspection::create([
            'equipment_id' => $validated['asset_type'] === 'equipment' ? $validated['equipment_id'] : null,
            'vehicle_id' => $validated['asset_type'] === 'vehicle' ? $validated['vehicle_id'] : null,
            'scheduled_date' => $validated['scheduled_date'],
            'remarks' => $validated['remarks'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        ActivityLog::record(
            'inspection.scheduled',
            "Scheduled inspection #{$inspection->id} for {$inspection->scheduled_date->format('Y-m-d')}.",
            $request->user()->id,
            Inspection::class,
            $inspection->id
        );

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('status', 'Inspection scheduled.');
    }

    public function show(Inspection $inspection): View
    {
        $inspection->load(['equipment', 'vehicle', 'recorder']);

        return view('inspections.show', compact('inspection'));
    }

    public function record(Request $request, Inspection $inspection): RedirectResponse
    {
        $validated = $request->validate([
            'inspection_date' => ['required', 'date'],
            'result' => ['required', Rule::in(array_keys(Inspection::RESULTS))],
            'next_due_date' => ['nullable', 'date', 'after_or_equal:inspection_date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $inspection, $validated) {
            $inspection->update([
                'inspection_date' => $validated['inspection_date'],
                'result' => $validated['result'],
                'remarks' => $validated['remarks'] ?? $inspection->remarks,
                'recorded_by' => $request->user()->id,
            ]);

            $asset = $inspection->equipment ?? $inspection->vehicle;
            if ($asset) {
                $nextDue = $validated['next_due_date'] ?? null;
                if (! $nextDue && $asset->inspection_interval_days) {
                    $nextDue = Carbon::parse($validated['inspection_date'])
                        ->addDays($asset->inspection_interval_days)
                        ->format('Y-m-d');
                }

                if ($nextDue) {
                    $asset->update(['next_inspection_due' => $nextDue]);
                }
            }

            ActivityLog::record(
                'inspection.recorded',
                "Recorded inspection #{$inspection->id} result: {$validated['result']}.",
                $request->user()->id,
                Inspection::class,
                $inspection->id
            );
        });

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('status', 'Inspection result recorded.');
    }
}
