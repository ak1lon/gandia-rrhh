<?php

namespace Tests\Feature;

use App\Models\PushNotification;
use App\Models\PushNotificationRecipientTracking;
use App\Models\User;
use App\Services\NotificationTrackingMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_destinatario_registra_el_embudo_y_sus_metricas(): void
    {
        $recipient = User::factory()->create(['role' => 'empleado']);
        $notification = PushNotification::query()->create([
            'title' => 'Aviso de prueba',
            'body' => 'Contenido de prueba',
            'sender' => 'RRHH Gandia',
            'reason' => 'Aviso',
            'priority' => 'normal',
            'notification_date' => now()->toDateString(),
            'sent_at' => now(),
            'recipients' => [$recipient->id],
            'status' => PushNotification::STATUS_ENVIADO,
        ]);
        PushNotificationRecipientTracking::query()->create([
            'push_notification_id' => $notification->id,
            'user_id' => $recipient->id,
            'sent_at' => now(),
        ]);

        $this->actingAs($recipient, 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('0.es_no_leida', true);

        $this->postJson("/api/notifications/{$notification->id}/tracking", [
            'event' => 'opened',
        ])->assertOk();
        $this->postJson("/api/notifications/{$notification->id}/tracking", [
            'event' => 'read',
        ])->assertOk();

        $tracking = PushNotificationRecipientTracking::query()
            ->where('push_notification_id', $notification->id)
            ->where('user_id', $recipient->id)
            ->firstOrFail();
        $this->assertNotNull($tracking->sent_at);
        $this->assertNotNull($tracking->received_at);
        $this->assertNotNull($tracking->opened_at);
        $this->assertNotNull($tracking->read_at);

        $metrics = app(NotificationTrackingMetrics::class)->forNotification($notification);
        $this->assertSame(1, $metrics['stages']['sent']['count']);
        $this->assertSame(1, $metrics['stages']['received']['count']);
        $this->assertSame(1, $metrics['stages']['opened']['count']);
        $this->assertSame(1, $metrics['stages']['read']['count']);
        $this->assertSame(100.0, $metrics['stages']['read']['percentage']);
    }

    public function test_el_usuario_no_puede_registrar_tracking_de_otro_destinatario(): void
    {
        $recipient = User::factory()->create(['role' => 'empleado']);
        $otherUser = User::factory()->create(['role' => 'empleado']);
        $notification = PushNotification::query()->create([
            'title' => 'Aviso de prueba',
            'body' => 'Contenido de prueba',
            'sender' => 'RRHH Gandia',
            'reason' => 'Aviso',
            'priority' => 'normal',
            'notification_date' => now()->toDateString(),
            'sent_at' => now(),
            'recipients' => [$recipient->id],
            'status' => PushNotification::STATUS_ENVIADO,
        ]);
        PushNotificationRecipientTracking::query()->create([
            'push_notification_id' => $notification->id,
            'user_id' => $recipient->id,
            'sent_at' => now(),
        ]);

        $this->actingAs($otherUser, 'sanctum')
            ->postJson("/api/notifications/{$notification->id}/tracking", [
                'event' => 'opened',
            ])
            ->assertNotFound();
    }
}
