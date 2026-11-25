<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $condition = (string) $request->query('condition', '');
        $showArchived = $request->boolean('archived');

        $items = Equipment::query()
            ->where('is_archived', $showArchived)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->whereLike('asset_code', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('category', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('serial_number', "%{$search}%", caseSensitive: false);
                });
            })
            ->when(array_key_exists($condition, Equipment::CONDITIONS), function ($query) use ($condition) {
                $query->where('condition_status', $condition);
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('equipment.index', compact('items', 'search', 'condition', 'showArchived'));
    }

    public function show(Equipment $equipment): View
    {
        $equipment->load([
            'inspections' => fn ($q) => $q->latest('scheduled_date')->limit(10),
            'maintenanceRecords' => fn ($q) => $q->latest('scheduled_date')->limit(10),
            'issueReports' => fn ($q) => $q->latest('submitted_at')->limit(10),
        ]);

        return view('equipment.show', compact('equipment'));
    }

    public function create(): View
    {
        return view('equipment.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $equipment = Equipment::create($validated);

        ActivityLog::record(
            'equipment.created',
            "Created equipment '{$equipment->name}' ({$equipment->asset_code}).",
            $request->user()->id,
            Equipment::class,
            $equipment->id
        );

        return redirect()
            ->route('equipment.index')
            ->with('status', "Equipment '{$equipment->name}' has been added.");
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipment.edit', compact('equipment'));
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $validated = $this->validatePayload($request, $equipment->id);
        $equipment->update($validated);

        ActivityLog::record(
            'equipment.updated',
            "Updated equipment '{$equipment->name}' ({$equipment->asset_code}).",
            $request->user()->id,
            Equipment::class,
            $equipment->id
        );

        return redirect()
            ->route('equipment.show', $equipment)
            ->with('status', "Equipment '{$equipment->name}' has been updated.");
    }

    public function toggleArchive(Request $request, Equipment $equipment): RedirectResponse
    {
        $equipment->update(['is_archived' => ! $equipment->is_archived]);
        $verb = $equipment->is_archived ? 'archived' : 'restored';

        ActivityLog::record(
            "equipment.{$verb}",
            ucfirst($verb)." equipment '{$equipment->name}' ({$equipment->asset_code}).",
            $request->user()->id,
            Equipment::class,
            $equipment->id
        );

        return redirect()
            ->route('equipment.index')
            ->with('status', "Equipment '{$equipment->name}' has been {$verb}.");
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'asset_code' => ['required', 'string', 'max:60', Rule::unique('equipment', 'asset_code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'condition_status' => ['required', Rule::in(array_keys(Equipment::CONDITIONS))],
            'availability_status' => ['required', Rule::in(array_keys(Equipment::AVAILABILITIES))],
            'inspection_interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'next_inspection_due' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
