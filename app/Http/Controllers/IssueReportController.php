<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\Vehicle;
use App\Services\EventNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IssueReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = (string) $request->query('status', '');
        $severity = (string) $request->query('severity', '');
        $sort = (string) $request->query('sort', 'newest');
        $sort = in_array($sort, ['newest', 'severity'], true) ? $sort : 'newest';
        $search = trim((string) $request->query('q', ''));

        $reports = IssueReport::query()
            ->with(['equipment', 'vehicle', 'submitter', 'reviewer'])
            ->when(! $user->isOfficer(), fn ($q) => $q->where('submitted_by', $user->id))
            ->when(array_key_exists($status, IssueReport::STATUSES), fn ($q) => $q->where('report_status', $status))
            ->when(array_key_exists($severity, IssueReport::SEVERITIES), fn ($q) => $q->where('severity', $severity))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereLike('title', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('description', "%{$search}%", caseSensitive: false);
                });
            })
            ->when($sort === 'severity', fn ($q) => $q->orderByRaw(
                "CASE severity WHEN 'high' THEN 0 WHEN 'medium' THEN 1 WHEN 'low' THEN 2 ELSE 3 END"
            ))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('issue-reports.index', compact('reports', 'status', 'severity', 'sort', 'search'));
    }

    public function create(Request $request): View
    {
        $equipmentList = Equipment::where('is_archived', false)->orderBy('name')->get();
        $vehicleList = Vehicle::where('is_archived', false)->orderBy('name')->get();
        $preselectedType = (string) $request->query('asset_type', 'equipment');
        $preselectedId = $request->query('asset_id');

        return view('issue-reports.create', compact(
            'equipmentList',
            'vehicleList',
            'preselectedType',
            'preselectedId'
        ));
    }

    public function store(Request $request, EventNotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'asset_type' => ['required', Rule::in(['equipment', 'vehicle'])],
            'equipment_id' => ['nullable', 'required_if:asset_type,equipment', 'integer', Rule::exists('equipment', 'id')],
            'vehicle_id' => ['nullable', 'required_if:asset_type,vehicle', 'integer', Rule::exists('vehicles', 'id')],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:3000'],
            'severity' => ['nullable', Rule::in(array_keys(IssueReport::SEVERITIES))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $photoPath = null;
        $photoMime = null;
        $photoData = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $photoPath = $file->store('issue-photos', 'local');
            $photoMime = $file->getMimeType();
            $photoData = base64_encode((string) file_get_contents($file->getRealPath()));
        }

        $report = DB::transaction(function () use ($request, $validated, $photoPath, $photoMime, $photoData, $notifications) {
            $report = IssueReport::create([
                'equipment_id' => $validated['asset_type'] === 'equipment' ? $validated['equipment_id'] : null,
                'vehicle_id' => $validated['asset_type'] === 'vehicle' ? $validated['vehicle_id'] : null,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'severity' => $validated['severity'] ?? null,
                'photo_path' => $photoPath,
                'photo_mime' => $photoMime,
                'photo_data' => $photoData,
                'report_status' => IssueReport::STATUS_SUBMITTED,
                'submitted_by' => $request->user()->id,
                'submitted_at' => now(),
            ]);

            ActivityLog::record(
                'issue_report.submitted',
                "Submitted issue report #{$report->id}: '{$report->title}'.",
                $request->user()->id,
                IssueReport::class,
                $report->id
            );
            $notifications->issueReportSubmitted($report, $request->user());

            return $report;
        });

        return redirect()
            ->route('issue-reports.show', $report)
            ->with('status', 'Issue report submitted for Officer review.');
    }

    public function show(Request $request, IssueReport $issueReport): View
    {
        $user = $request->user();
        if (! $user->isOfficer() && $issueReport->submitted_by !== $user->id) {
            abort(403, 'You do not have permission to view this issue report.');
        }

        $issueReport->load(['equipment', 'vehicle', 'submitter.personnel', 'reviewer']);
        $asset = $issueReport->equipment ?? $issueReport->vehicle;
        $asset?->load([
            'inspections' => fn ($query) => $query->orderByDesc('scheduled_date')->limit(3),
            'maintenanceRecords' => fn ($query) => $query->orderByDesc('scheduled_date')->limit(3),
        ]);

        return view('issue-reports.show', compact('issueReport', 'asset'));
    }

    public function photo(Request $request, IssueReport $issueReport): StreamedResponse|Response
    {
        $user = $request->user();
        if (! $user->isOfficer() && $issueReport->submitted_by !== $user->id) {
            abort(403, 'You do not have permission to view this attachment.');
        }

        // Prefer the database copy: it survives redeploys on hosts without a
        // persistent disk.
        if ($issueReport->photo_data) {
            return response(base64_decode($issueReport->photo_data), 200, [
                'Content-Type' => $issueReport->photo_mime ?: 'application/octet-stream',
                'Cache-Control' => 'private, max-age=0, no-store',
            ]);
        }

        if (! $issueReport->photo_path || ! Storage::disk('local')->exists($issueReport->photo_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($issueReport->photo_path);
    }

    public function review(
        Request $request,
        IssueReport $issueReport,
        EventNotificationService $notifications
    ): RedirectResponse {
        $validated = $request->validate([
            'report_status' => ['required', Rule::in([
                IssueReport::STATUS_UNDER_REVIEW,
                IssueReport::STATUS_APPROVED,
                IssueReport::STATUS_REJECTED,
            ])],
            'review_remarks' => [
                Rule::requiredIf($request->input('report_status') === IssueReport::STATUS_REJECTED),
                'nullable',
                'string',
                'max:2000',
            ],
            'update_asset_condition' => ['nullable', Rule::in(array_keys(Equipment::CONDITIONS))],
        ], [
            'review_remarks.required' => 'Please provide review remarks when rejecting an issue report.',
        ]);

        $previousStatus = $issueReport->report_status;

        DB::transaction(function () use ($request, $issueReport, $validated, $previousStatus, $notifications) {
            $issueReport->update([
                'report_status' => $validated['report_status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_remarks' => $validated['review_remarks'] ?? null,
            ]);

            if ($validated['report_status'] === IssueReport::STATUS_APPROVED && ! empty($validated['update_asset_condition'])) {
                $asset = $issueReport->equipment ?? $issueReport->vehicle;
                if ($asset) {
                    $asset->update(['condition_status' => $validated['update_asset_condition']]);
                }
            }

            ActivityLog::record(
                'issue_report.reviewed',
                "Marked issue report #{$issueReport->id} as '{$validated['report_status']}'.",
                $request->user()->id,
                IssueReport::class,
                $issueReport->id
            );

            if ($previousStatus !== $issueReport->report_status) {
                $notifications->issueReportStatusChanged(
                    $issueReport,
                    $previousStatus,
                    $request->user()
                );
            }
        });

        return redirect()
            ->route('issue-reports.show', $issueReport)
            ->with('status', 'Issue report review saved.');
    }
}
