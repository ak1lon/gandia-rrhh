<?php

namespace App\Services;

use App\Models\PushNotification;
use Illuminate\Support\Facades\DB;

class NotificationTrackingMetrics
{
    public function forNotification(PushNotification $notification): array
    {
        $aggregates = DB::table('push_notification_recipient_tracking')
            ->where('push_notification_id', $notification->id)
            ->selectRaw(
                'COUNT(sent_at) AS sent_count, COUNT(received_at) AS received_count, COUNT(opened_at) AS opened_count, COUNT(read_at) AS read_count',
            )
            ->first();

        return $this->summarize(
            count($this->recipientIds($notification->recipients)),
            $aggregates,
        );
    }

    public function global(): array
    {
        $recipientCount = 0;
        PushNotification::query()
            ->whereNotNull('sent_at')
            ->select(['id', 'recipients'])
            ->orderBy('id')
            ->chunkById(500, function ($notifications) use (&$recipientCount): void {
                foreach ($notifications as $notification) {
                    $recipientCount += count($this->recipientIds($notification->recipients));
                }
            });

        $sentNotifications = DB::table('push_notifications')
            ->whereNotNull('sent_at')
            ->whereNull('deleted_at')
            ->select('id');
        $aggregates = DB::table('push_notification_recipient_tracking')
            ->whereIn('push_notification_id', $sentNotifications)
            ->selectRaw(
                'COUNT(sent_at) AS sent_count, COUNT(received_at) AS received_count, COUNT(opened_at) AS opened_count, COUNT(read_at) AS read_count',
            )
            ->first();

        return $this->summarize($recipientCount, $aggregates);
    }

    private function recipientIds(mixed $recipients): array
    {
        return collect(is_array($recipients) ? $recipients : [])
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->all();
    }

    private function summarize(int $recipientCount, ?object $aggregates): array
    {
        $counts = [
            'sent' => (int) ($aggregates->sent_count ?? 0),
            'received' => (int) ($aggregates->received_count ?? 0),
            'opened' => (int) ($aggregates->opened_count ?? 0),
            'read' => (int) ($aggregates->read_count ?? 0),
        ];

        $stages = [];
        $previousCount = $recipientCount;
        foreach ($counts as $stage => $count) {
            $stages[$stage] = [
                'count' => $count,
                'percentage' => $recipientCount > 0
                    ? round(($count / $recipientCount) * 100, 1)
                    : 0.0,
                'conversion_percentage' => $previousCount > 0
                    ? round(($count / $previousCount) * 100, 1)
                    : 0.0,
            ];
            $previousCount = $count;
        }

        return [
            'recipients' => $recipientCount,
            'stages' => $stages,
        ];
    }
}
