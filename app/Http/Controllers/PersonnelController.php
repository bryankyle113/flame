<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Personnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PersonnelController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $availability = (string) $request->query('availability', '');
        $showInactive = $request->boolean('inactive');

        $personnel = Personnel::query()
            ->where('is_active', ! $showInactive)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->whereLike('full_name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('badge_number', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('rank_or_position', "%{$search}%", caseSensitive: false);
                });
            })
            ->when(array_key_exists($availability, Personnel::AVAILABILITIES), function ($query) use ($availability) {
                $query->where('availability_status', $availability);
            })
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('personnel.index', compact('personnel', 'search', 'availability', 'showInactive'));
    }

    public function show(Request $request, Personnel $personnel): View
    {
        $personnel->load('assignments.recorder', 'user');
        $isOfficer = $request->user()->isOfficer();

        return view('personnel.show', compact('personnel', 'isOfficer'));
    }

    public function create(): View
    {
        return view('personnel.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $person = Personnel::create($validated);

        ActivityLog::record(
            'personnel.created',
            "Created personnel record '{$person->full_name}'.",
            $request->user()->id,
            Personnel::class,
            $person->id
        );

        return redirect()
            ->route('personnel.show', $person)
            ->with('status', "Personnel record for '{$person->full_name}' has been created.");
    }

    public function edit(Personnel $personnel): View
    {
        return view('personnel.edit', compact('personnel'));
    }

    public function update(Request $request, Personnel $personnel): RedirectResponse
    {
        $validated = $this->validatePayload($request, $personnel->id);
        $personnel->update($validated);

        ActivityLog::record(
            'personnel.updated',
            "Updated personnel record '{$personnel->full_name}'.",
            $request->user()->id,
            Personnel::class,
            $personnel->id
        );

        return redirect()
            ->route('personnel.show', $personnel)
            ->with('status', "Personnel record for '{$personnel->full_name}' has been updated.");
    }

    public function toggleActive(Request $request, Personnel $personnel): RedirectResponse
    {
        $personnel->update(['is_active' => ! $personnel->is_active]);
        $verb = $personnel->is_active ? 'activated' : 'deactivated';

        ActivityLog::record(
            "personnel.{$verb}",
            ucfirst($verb)." personnel record '{$personnel->full_name}'.",
            $request->user()->id,
            Personnel::class,
            $personnel->id
        );

        return redirect()
            ->route('personnel.index')
            ->with('status', "Personnel record for '{$personnel->full_name}' has been {$verb}.");
    }

    public function storeAssignment(Request $request, Personnel $personnel): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'shift_or_schedule' => ['nullable', 'string', 'max:150'],
            'assigned_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:assigned_at'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment = $personnel->assignments()->create([
            ...$validated,
            'recorded_by' => $request->user()->id,
        ]);

        ActivityLog::record(
            'assignment.created',
            "Assigned '{$assignment->title}' to '{$personnel->full_name}'.",
            $request->user()->id,
            Assignment::class,
            $assignment->id
        );

        return redirect()
            ->route('personnel.show', $personnel)
            ->with('status', 'Assignment recorded.');
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'badge_number' => ['nullable', 'string', 'max:50', Rule::unique('personnel', 'badge_number')->ignore($ignoreId)],
            'rank_or_position' => ['nullable', 'string', 'max:100'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'availability_status' => ['required', Rule::in(array_keys(Personnel::AVAILABILITIES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
