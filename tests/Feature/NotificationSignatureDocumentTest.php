<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\FirmaEvidencia;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\NotificationSignatureDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationSignatureDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_un_documento_pendiente_por_destinatario_interno(): void
    {
        Storage::fake('local');

        $empleado = User::factory()->create([
            'role' => 'empleado',
            'name' => 'Empleado Firma',
        ]);

        $notification = PushNotification::create([
            'title' => 'Notificación que requiere firma',
            'body' => 'Debe leer y firmar el presente comunicado.',
            'sender' => 'RRHH',
            'reason' => 'Capacitación',
            'priority' => 'normal',
            'notification_date' => now()->toDateString(),
            'recipients' => [$empleado->id],
            'status' => PushNotification::STATUS_PROCESANDO,
            'requiere_firma' => true,
        ]);

        app(NotificationSignatureDocumentService::class)->crearPendientes($notification);

        $documento = Documento::query()
            ->where('push_notification_id', $notification->id)
            ->where('user_id', $empleado->id)
            ->firstOrFail();

        $this->assertSame(Documento::ESTADO_PENDIENTE, $documento->estado_firma);
        $this->assertTrue((bool) $documento->requiere_firma);
        $this->assertSame(Documento::TIPO_NOTIFICACION, $documento->tipo);
        $this->assertTrue(Storage::disk('local')->exists($documento->archivo_path));
    }

    public function test_el_registro_de_evidencia_no_puede_modificarse(): void
    {
        $empleado = User::factory()->create(['role' => 'empleado']);
        $documento = Documento::create([
            'user_id' => $empleado->id,
            'codigo' => 'DOC-INMUTABLE',
            'tipo' => Documento::TIPO_DOCUMENTO,
            'titulo' => 'Documento',
            'estado_firma' => Documento::ESTADO_FIRMADO,
            'requiere_firma' => true,
        ]);

        $evidencia = FirmaEvidencia::create([
            'documento_id' => $documento->id,
            'user_id' => $empleado->id,
            'push_notification_id' => null,
            'token' => str_repeat('a', 64),
            'conforme' => true,
            'pdf_original_hash' => str_repeat('b', 64),
            'pdf_firmado_hash' => str_repeat('c', 64),
            'firma_path' => 'firmas/test.png',
            'pdf_original_path' => 'documentos/test-original.pdf',
            'pdf_firmado_path' => 'documentos/test-firmado.pdf',
            'firmado_at' => now(),
        ]);

        $this->expectException(\LogicException::class);
        $evidencia->update(['conforme' => false]);
    }
}
