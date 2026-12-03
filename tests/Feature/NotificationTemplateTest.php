<?php

namespace Tests\Feature;

use App\Models\Motivo;
use App\Models\PushNotification;
use App\Models\PushNotificationTemplate;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class NotificationTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_puede_guardar_y_cargar_una_plantilla_de_notificacion(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $motivo = Motivo::query()->create([
            'codigo' => 'aviso_general',
            'descripcion' => 'AVISO GENERAL',
            'activo' => true,
        ]);

        $this->post(route('cola-revision.templates.store'), [
            'template_name' => 'Aviso general',
            'title' => 'Información importante',
            'motivo_id' => $motivo->id,
            'reason' => 'AVISO GENERAL',
            'body' => 'Mensaje reutilizable',
            'sender' => 'RRHH Gandia',
            'sender_show_section' => '1',
            'priority' => 'alta',
            'link_url' => 'https://example.com/aviso',
            'action_text' => 'Abrir aviso',
        ])->assertRedirect(route('cola-revision.index'));

        $template = PushNotificationTemplate::query()->firstOrFail();
        $this->assertSame($motivo->id, $template->motivo_id);
        $this->getJson(route('cola-revision.templates.show', $template))
            ->assertOk()
            ->assertJsonPath('title', 'Información importante')
            ->assertJsonPath('body', 'Mensaje reutilizable')
            ->assertJsonPath('link_url', 'https://example.com/aviso');
    }

    public function test_motivo_devuelve_la_ultima_notificacion_enviada_y_no_una_programada(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $motivo = Motivo::query()->create([
            'codigo' => 'cambio_turno',
            'descripcion' => 'CAMBIO DE TURNO',
            'activo' => true,
        ]);

        PushNotification::query()->create([
            'title' => 'Envío anterior',
            'body' => 'Texto anterior',
            'sender' => 'RRHH Gandia',
            'reason' => $motivo->descripcion,
            'motivo_id' => $motivo->id,
            'priority' => 'normal',
            'notification_date' => now()->toDateString(),
            'sent_at' => now()->subDay(),
            'recipients' => [],
            'status' => PushNotification::STATUS_ENVIADO,
        ]);
        PushNotification::query()->create([
            'title' => 'Último envío',
            'body' => 'Texto más reciente',
            'sender' => 'RRHH Gandia',
            'reason' => $motivo->descripcion,
            'motivo_id' => $motivo->id,
            'priority' => 'alta',
            'notification_date' => now()->toDateString(),
            'sent_at' => now(),
            'recipients' => [],
            'status' => PushNotification::STATUS_ENVIADO,
        ]);
        PushNotification::query()->create([
            'title' => 'Programada',
            'body' => 'No debe precargarse',
            'sender' => 'RRHH Gandia',
            'reason' => $motivo->descripcion,
            'motivo_id' => $motivo->id,
            'priority' => 'baja',
            'notification_date' => now()->toDateString(),
            'recipients' => [],
            'status' => PushNotification::STATUS_PROGRAMADA,
        ]);

        $this->getJson(route('cola-revision.motivo-latest', $motivo))
            ->assertOk()
            ->assertJsonPath('notification.title', 'Último envío')
            ->assertJsonPath('notification.body', 'Texto más reciente');
    }

    public function test_notificacion_guardada_con_motivo_id_conserva_el_motivo_del_catalogo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'empleado',
            'fcm_token' => null,
        ]);
        $motivo = Motivo::query()->create([
            'codigo' => 'aviso_seguridad',
            'descripcion' => 'AVISO DE SEGURIDAD',
            'activo' => true,
        ]);

        $firebase = Mockery::mock(FirebaseNotificationService::class);
        $firebase->shouldNotReceive('sendToDevice');
        $this->app->instance(FirebaseNotificationService::class, $firebase);

        $this->actingAs($admin)
            ->post(route('cola-revision.store'), [
                'motivo_id' => $motivo->id,
                'reason' => 'Motivo editable ignorado',
                'body' => 'Mensaje de seguridad',
                'sender' => 'RRHH Gandia',
                'priority' => 'normal',
                'send_mode' => 'now',
                'recipients' => [$employee->id],
            ])
            ->assertRedirect(route('cola-revision.index'));

        $notification = PushNotification::query()->firstOrFail();
        $this->assertSame($motivo->id, $notification->motivo_id);
        $this->assertSame($motivo->descripcion, $notification->reason);
        $this->assertSame($motivo->descripcion, $notification->title);
    }
}
