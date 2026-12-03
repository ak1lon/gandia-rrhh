<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_notification_recipient_tracking', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('push_notification_id')
                ->constrained('push_notifications')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['push_notification_id', 'user_id'], 'notification_recipient_tracking_unique');
            $table->index(['user_id', 'read_at'], 'notification_recipient_tracking_user_read_idx');
        });

        DB::table('push_notifications')
            ->whereNotNull('sent_at')
            ->select(['id', 'recipients', 'firebase_responses', 'sent_at'])
            ->orderBy('id')
            ->chunkById(200, function ($notifications): void {
                foreach ($notifications as $notification) {
                    $recipients = json_decode((string) $notification->recipients, true);
                    $responses = json_decode((string) $notification->firebase_responses, true);
                    if (! is_array($recipients) || ! is_array($responses)) {
                        continue;
                    }

                    $recipientIds = array_values(array_unique(array_filter(
                        $recipients,
                        static fn (mixed $recipientId): bool => is_numeric($recipientId),
                    )));

                    foreach ($recipientIds as $recipientId) {
                        $response = $responses[(string) $recipientId] ?? null;
                        if (! is_array($response) || ! (bool) ($response['success'] ?? false)) {
                            continue;
                        }

                        DB::table('push_notification_recipient_tracking')->insertOrIgnore([
                            'push_notification_id' => $notification->id,
                            'user_id' => (int) $recipientId,
                            'sent_at' => $notification->sent_at,
                            'created_at' => $notification->sent_at,
                            'updated_at' => $notification->sent_at,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_notification_recipient_tracking');
    }
};
