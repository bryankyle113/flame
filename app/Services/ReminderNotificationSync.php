<?php

namespace App\Services;

use App\Models\InAppNotification;
use App\Models\Inspection;
use App\Models\IssueReport;
use App\Models\Supply;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReminderNotificationSync
{
    public function sync(User $user): void
    {
        $user->loadMissing('role');

        if (! $user->isActive() || (! $user->isOfficer() && ! $user->isPersonnel())) {
            return;
        }

        $items = $user->isOfficer()
            ? $this->officerReminders()
            : $this->personnelReminders($user);

        DB::transaction(function () use ($user, $items) {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($user->isPersonnel()) {
                InAppNotification::query()
                    ->where('user_id', $user->id)
                    ->where('source_type', 'issue_report')
                    ->whereNotIn('source_id', IssueReport::query()
                        ->select('id')
                        ->where('submitted_by', $user->id))
                    ->delete();
            }

            $existing = InAppNotification::query()
                ->where('user_id', $user->id)
                ->get()
                ->keyBy(fn (InAppNotification $notification) => $this->sourceKey(
                    $notification->source_type,
                    $notification->source_id
                ));
            $activeKeys = [];

            foreach ($items as $item) {
                $key = $this->sourceKey($item['source_type'], $item['source_id']);
                $activeKeys[$key] = true;
                $notification = $existing->get($key);

                if (! $notification) {
                    InAppNotification::create([
                        'user_id' => $user->id,
                        ...$item,
                    ]);

                    continue;
                }

                $wasResolved = $notification->resolved_at !== null;
                $notification->fill([
                    ...$item,
                    'resolved_at' => null,
                ]);

                if ($wasResolved) {
                    $notification->read_at = null;
                    $notification->created_at = now();
                }

                if ($notification->isDirty()) {
                    $notification->save();
                }
            }

            foreach ($existing as $key => $notification) {
                if (! isset($activeKeys[$key]) && $notification->resolved_at === null) {
                    $notification->update(['resolved_at' => now()]);
                }
            }
        });
    }

    private function officerReminders(): array
    {
        $items = Inspection::query()
            ->with(['equipment', 'vehicle'])
            ->whereNull('inspection_date')
            ->where('scheduled_date', '<', today())
            ->orderBy('scheduled_date')
            ->get()
            ->map(fn (Inspection $inspection) => [
                'category' => 'overdue_inspection',
                'source_type' => 'inspection',
                'source_id' => $inspection->id,
                'title' => 'Overdue inspection',
                'message' => "{$inspection->assetLabel()} was scheduled for {$inspection->scheduled_date->format('M d, Y')}.",
                'action_url' => route('inspections.show', $inspection, false),
            ]);

        $items = $items->concat(Supply::query()
            ->where('is_archived', false)
            ->whereColumn('current_balance', '<=', 'reorder_threshold')
            ->orderBy('current_balance')
            ->get()
            ->map(fn (Supply $supply) => [
                'category' => 'low_stock_supply',
                'source_type' => 'supply',
                'source_id' => $supply->id,
                'title' => 'Low-stock supply',
                'message' => "{$supply->name} has {$supply->current_balance} {$supply->unit} on hand; reorder threshold is {$supply->reorder_threshold}.",
                'action_url' => route('supplies.show', $supply, false),
            ]));

        return $items->concat($this->pendingIssueReports()->map(
            fn (IssueReport $report) => $this->issueReportReminder($report)
        ))->all();
    }

    private function personnelReminders(User $user): array
    {
        return IssueReport::query()
            ->with(['equipment', 'vehicle'])
            ->where('submitted_by', $user->id)
            ->whereIn('report_status', [IssueReport::STATUS_SUBMITTED, IssueReport::STATUS_UNDER_REVIEW])
            ->orderByDesc('submitted_at')
            ->get()
            ->map(fn (IssueReport $report) => $this->issueReportReminder($report))
            ->all();
    }

    private function pendingIssueReports()
    {
        return IssueReport::query()
            ->with(['equipment', 'vehicle', 'submitter'])
            ->whereIn('report_status', [IssueReport::STATUS_SUBMITTED, IssueReport::STATUS_UNDER_REVIEW])
            ->orderByDesc('submitted_at')
            ->get();
    }

    private function issueReportReminder(IssueReport $report): array
    {
        return [
            'category' => 'pending_issue_report',
            'source_type' => 'issue_report',
            'source_id' => $report->id,
            'title' => 'Issue report awaiting review',
            'message' => "{$report->title} — {$report->assetLabel()}.",
            'action_url' => route('issue-reports.show', $report, false),
        ];
    }

    private function sourceKey(string $sourceType, int|string $sourceId): string
    {
        return "{$sourceType}:{$sourceId}";
    }
}
