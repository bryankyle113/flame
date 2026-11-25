<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $condition = (string) $request->query('condition', '');
        $showArchived = $request->boolean('archived');

        $vehicles = Vehicle::query()
            ->where('is_archived', $showArchived)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->whereLike('unit_code', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('plate_number', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('vehicle_type', "%{$search}%", caseSensitive: false);
                });
            })
            ->when(array_key_exists($condition, Vehicle::CONDITIONS), function ($query) use ($condition) {
                $query->where('condition_status', $condition);
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('vehicles.index', compact('vehicles', 'search', 'condition', 'showArchived'));
    }

    public function show(Vehicle $vehicle): View
    {
        $vehicle->load([
            'inspections' => fn ($q) => $q->latest('scheduled_date')->limit(10),
            'maintenanceRecords' => fn ($q) => $q->latest('scheduled_date')->limit(10),
            'issueReports' => fn ($q) => $q->latest('submitted_at')->limit(10),
        ]);

        return view('vehicles.show', compact('vehicle'));
    }

    public function create(): View
    {
        return view('vehicles.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $vehicle = Vehicle::create($validated);

        ActivityLog::record(
            'vehicle.created',
            "Created vehicle '{$vehicle->name}' ({$vehicle->unit_code}).",
            $request->user()->id,
            Vehicle::class,
            $vehicle->id
        );

        return redirect()
            ->route('vehicles.index')
            ->with('status', "Vehicle '{$vehicle->name}' has been added.");
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('vehicles.edit', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $this->validatePayload($request, $vehicle->id);
        $vehicle->update($validated);

        ActivityLog::record(
            'vehicle.updated',
            "Updated vehicle '{$vehicle->name}' ({$vehicle->unit_code}).",
            $request->user()->id,
            Vehicle::class,
            $vehicle->id
        );

        return redirect()
            ->route('vehicles.show', $vehicle)
            ->with('status', "Vehicle '{$vehicle->name}' has been updated.");
    }

    public function toggleArchive(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update(['is_archived' => ! $vehicle->is_archived]);
        $verb = $vehicle->is_archived ? 'archived' : 'restored';

        ActivityLog::record(
            "vehicle.{$verb}",
            ucfirst($verb)." vehicle '{$vehicle->name}' ({$vehicle->unit_code}).",
            $request->user()->id,
            Vehicle::class,
            $vehicle->id
        );

        return redirect()
            ->route('vehicles.index')
            ->with('status', "Vehicle '{$vehicle->name}' has been {$verb}.");
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'unit_code' => ['required', 'string', 'max:60', Rule::unique('vehicles', 'unit_code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'plate_number' => ['nullable', 'string', 'max:40', Rule::unique('vehicles', 'plate_number')->ignore($ignoreId)],
            'vehicle_type' => ['required', 'string', 'max:100'],
            'condition_status' => ['required', Rule::in(array_keys(Vehicle::CONDITIONS))],
            'availability_status' => ['required', Rule::in(array_keys(Vehicle::AVAILABILITIES))],
            'inspection_interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'next_inspection_due' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
