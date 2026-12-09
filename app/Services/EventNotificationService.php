<?php

namespace App\Services;

use App\Models\InAppNotification;
use App\Models\IssueReport;
use App\Models\MaintenanceRecord;
use App\Models\Role;
use App\Models\User;

class EventNotificationService
{
    public function issueReportSubmitted(IssueReport $report, User $actor): void
    {
        $recipients = User::query()
            ->where('account_status', User::STATUS_ACTIVE)
            ->where('id', '!=', $actor->id)
            ->whereHas('role', fn ($query) => $query->where('name', Role::OFFICER))
            ->get();

        foreach ($recipients as $recipient) {
            $this->notify(
                $recipient,
                'issue_report',
                $report->id,
                'submitted',
                'issue_report_submitted',
                'New issue report submitted',
                "{$report->title} — {$report->assetLabel()}.",
                route('issue-reports.show', $report, false)
            );
        }
    }

    public function issueReportStatusChanged(
        IssueReport $report,
        string $previousStatus,
        User $actor
    ): void {
        $recipient = $report->submitter;

        if (! $recipient || ! $recipient->isActive() || $recipient->is($actor)) {
            return;
        }

        $statusLabel = IssueReport::STATUSES[$report->report_status] ?? $report->report_status;

        $this->notify(
            $recipient,
            'issue_report',
            $report->id,
            "status:{$previousStatus}:{$report->report_status}",
            'issue_report_status_changed',
            "Issue report {$statusLabel}",
            "{$report->title} — {$report->assetLabel()}.",
            route('issue-reports.show', $report, false)
        );
    }

    public function maintenanceStatusChanged(
        MaintenanceRecord $record,
        string $previousStatus,
        User $actor
    ): void {
        $recipient = User::query()->find($record->recorded_by);

        if (! $recipient || ! $recipient->isActive() || $recipient->is($actor)) {
            return;
        }

        $statusLabel = MaintenanceRecord::STATUSES[$record->status] ?? $record->status;

        $this->notify(
            $recipient,
            'maintenance_record',
            $record->id,
            "status:{$previousStatus}:{$record->status}",
            'maintenance_status_changed',
            "Maintenance {$statusLabel}",
            "{$record->assetLabel()} — {$record->maintenance_type} maintenance.",
            route('maintenance.show', $record, false)
        );
    }

    private function notify(
        User $recipient,
        string $sourceType,
        int $sourceId,
        string $eventKey,
        string $category,
        string $title,
        string $message,
        string $actionUrl
    ): void {
        InAppNotification::query()->firstOrCreate(
            [
                'user_id' => $recipient->id,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'event_key' => $eventKey,
            ],
            [
                'category' => $category,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ]
        );
    }
}
