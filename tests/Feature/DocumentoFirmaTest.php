<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Tcpdf\Fpdi;
use Tests\TestCase;

class DocumentoFirmaTest extends TestCase
{
    use RefreshDatabase;

    public function test_bloquea_la_clave_de_firma_tras_cinco_intentos_fallidos(): void
    {
        $usuario = User::factory()->create(['clave_firma' => '123456']);
        $documento = $this->crearDocumento($usuario, Documento::ESTADO_PENDIENTE);

        for ($intento = 1; $intento <= 5; $intento++) {
            $this->actingAs($usuario, 'sanctum')
                ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                    'clave_firma' => '000000',
                    'conforme' => true,
                ])
                ->assertUnprocessable();
        }

        $this->assertTrue(Cache::has('signature-lock:'.$usuario->id));
        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                'clave_firma' => '123456',
                'conforme' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('clave_firma');
    }

    public function test_endpoint_de_firma_requiere_sesion_autenticada(): void
    {
        $usuario = User::factory()->create(['clave_firma' => '123456']);
        $documento = $this->crearDocumento($usuario, Documento::ESTADO_PENDIENTE);

        $this->postJson("/api/v1/documentos/{$documento->id}/firma", [
            'clave_firma' => '123456',
            'conforme' => true,
        ])->assertUnauthorized();
    }

    public function test_no_permite_firmar_un_documento_ya_firmado(): void
    {
        $usuario = User::factory()->create(['clave_firma' => '123456']);
        $documento = $this->crearDocumento($usuario, Documento::ESTADO_FIRMADO);

        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                'clave_firma' => '123456',
                'conforme' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('documento');

        $this->assertDatabaseHas('documentos', [
            'id' => $documento->id,
            'estado_firma' => Documento::ESTADO_FIRMADO,
        ]);
    }

    public function test_no_permite_firmar_sin_una_clave_activa(): void
    {
        $usuario = User::factory()->create();
        $documento = $this->crearDocumento($usuario, Documento::ESTADO_PENDIENTE);

        $this->actingAs($usuario, 'sanctum')
            ->getJson('/api/user/rubrica')
            ->assertUnprocessable();

        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                'clave_firma' => '123456',
                'conforme' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('clave_firma');

        $this->assertDatabaseHas('documentos', [
            'id' => $documento->id,
            'estado_firma' => Documento::ESTADO_PENDIENTE,
        ]);
    }

    public function test_listado_incluye_todos_los_tipos_aunque_llegue_el_filtro_legacy_general(): void
    {
        $usuario = User::factory()->create();
        $recibo = $this->crearDocumento($usuario, Documento::ESTADO_PENDIENTE);
        $documento = Documento::query()->create([
            'user_id' => $usuario->id,
            'codigo' => 'documento-firmado',
            'tipo' => Documento::TIPO_DOCUMENTO,
            'titulo' => 'Documento firmado',
            'estado_firma' => Documento::ESTADO_FIRMADO,
            'requiere_firma' => true,
        ]);
        Documento::query()->create([
            'user_id' => $usuario->id,
            'codigo' => 'notificacion',
            'tipo' => Documento::TIPO_NOTIFICACION,
            'titulo' => 'Notificación',
            'estado_firma' => Documento::ESTADO_NO_REQUIERE_FIRMA,
            'requiere_firma' => false,
        ]);

        $this->actingAs($usuario, 'sanctum')
            ->getJson('/api/v1/documentos?tipo=general')
            ->assertOk()
            ->assertJsonCount(3, 'documentos')
            ->assertJsonFragment([
                'id' => $recibo->id,
                'tipo' => Documento::TIPO_RECIBO_SUELDO,
            ])
            ->assertJsonFragment([
                'id' => $documento->id,
                'estado_firma' => Documento::ESTADO_FIRMADO,
            ]);

        $this->actingAs($usuario, 'sanctum')
            ->getJson('/api/v1/documentos?tipo=general&estado_firma=firmado')
            ->assertOk()
            ->assertJsonCount(1, 'documentos')
            ->assertJsonPath('documentos.0.id', $documento->id);
    }

    public function test_verifica_clave_activa_y_guarda_el_codigo_de_disconformidad(): void
    {
        Storage::fake('local');
        $usuario = User::factory()->create(['clave_firma' => '123456']);
        $rubrica = $this->crearRubricaPng();
        $rubricaPath = "firmas/{$usuario->id}.png";
        Storage::disk('local')->put($rubricaPath, $rubrica);
        $usuario->forceFill(['rubrica_path' => $rubricaPath])->save();
        $documento = $this->crearDocumento($usuario, Documento::ESTADO_PENDIENTE);

        $payload = [
            'conforme' => false,
            'codigo_disconformidad' => 'INC-2026-0042',
        ];

        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                'clave_firma' => '123456',
                'conforme' => false,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('codigo_disconformidad');

        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                ...$payload,
                'clave_firma' => '654321',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('clave_firma');

        $this->assertDatabaseHas('documentos', [
            'id' => $documento->id,
            'estado_firma' => Documento::ESTADO_PENDIENTE,
        ]);

        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                ...$payload,
                'clave_firma' => '123456',
            ])
            ->assertOk()
            ->assertJsonPath('documento.estado_firma', Documento::ESTADO_FIRMADO)
            ->assertJsonPath('documento.codigo_disconformidad', 'INC-2026-0042');

        $documentoFirmado = $documento->fresh();
        $this->assertNotNull($documentoFirmado->firma_path);
        $this->assertSame(
            $rubrica,
            Storage::disk('local')->get($documentoFirmado->firma_path),
        );
    }

    public function test_al_firmar_un_pdf_genera_una_copia_sellada_y_conserva_el_original(): void
    {
        Storage::fake('local');
        $usuario = User::factory()->create([
            'clave_firma' => '123456',
            'name' => 'Empleado de Prueba',
            'legajo' => '4001',
        ]);
        $rubrica = $this->crearRubricaPng();
        $rubricaPath = "firmas/{$usuario->id}.png";
        Storage::disk('local')->put($rubricaPath, $rubrica);
        $usuario->forceFill(['rubrica_path' => $rubricaPath])->save();

        $pdfOriginal = new \TCPDF;
        $pdfOriginal->AddPage();
        $pdfOriginal->SetFont('helvetica', '', 12);
        $pdfOriginal->Cell(0, 10, 'Primera página');
        $pdfOriginal->AddPage();
        $pdfOriginal->Cell(0, 10, 'Última página');
        $archivoOriginal = $pdfOriginal->Output('original.pdf', 'S');
        $archivoPath = "publicaciones/recibo-{$usuario->id}.pdf";
        Storage::disk('local')->put($archivoPath, $archivoOriginal);

        $documento = $this->crearDocumento($usuario, Documento::ESTADO_PENDIENTE);
        $documento->forceFill(['archivo_path' => $archivoPath])->save();

        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                'clave_firma' => '123456',
                'conforme' => true,
            ])
            ->assertOk()
            ->assertJsonPath('documento.estado_firma', Documento::ESTADO_FIRMADO);

        $documentoFirmado = $documento->fresh();
        $this->assertNotNull($documentoFirmado->archivo_firmado_path);
        $this->assertTrue(Storage::disk('local')->exists($documentoFirmado->archivo_firmado_path));
        $this->assertSame($archivoOriginal, Storage::disk('local')->get($archivoPath));

        $pdfFirmado = Storage::disk('local')->get($documentoFirmado->archivo_firmado_path);
        $this->assertNotSame($archivoOriginal, $pdfFirmado);
        $this->assertStringContainsString('/Subtype /Image', $pdfFirmado);
        $lectorPdf = new Fpdi;
        $this->assertSame(
            2,
            $lectorPdf->setSourceFile(Storage::disk('local')->path($documentoFirmado->archivo_firmado_path)),
        );

        $respuestaArchivo = $this->actingAs($usuario, 'sanctum')
            ->get("/api/v1/documentos/{$documento->id}/archivo")
            ->assertOk();

        $this->assertSame($pdfFirmado, $respuestaArchivo->streamedContent());

        $otroUsuario = User::factory()->create();
        $this->actingAs($otroUsuario, 'sanctum')
            ->get("/api/v1/documentos/{$documento->id}/archivo")
            ->assertNotFound();
    }

    public function test_no_marca_como_firmado_si_el_pdf_original_no_es_procesable(): void
    {
        Storage::fake('local');
        $usuario = User::factory()->create(['clave_firma' => '123456']);
        $rubrica = $this->crearRubricaPng();
        $rubricaPath = "firmas/{$usuario->id}.png";
        Storage::disk('local')->put($rubricaPath, $rubrica);
        $usuario->forceFill(['rubrica_path' => $rubricaPath])->save();

        $archivoPath = "publicaciones/recibo-{$usuario->id}.pdf";
        Storage::disk('local')->put($archivoPath, 'No es un PDF');
        $documento = $this->crearDocumento($usuario, Documento::ESTADO_PENDIENTE);
        $documento->forceFill(['archivo_path' => $archivoPath])->save();

        $this->actingAs($usuario, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                'clave_firma' => '123456',
                'conforme' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('archivo');

        $this->assertDatabaseHas('documentos', [
            'id' => $documento->id,
            'estado_firma' => Documento::ESTADO_PENDIENTE,
            'archivo_firmado_path' => null,
        ]);
    }

    public function test_rubrica_registrada_se_entrega_solo_a_usuario_autenticado(): void
    {
        Storage::fake('local');
        $usuario = User::factory()->create(['clave_firma' => '123456']);
        $rubrica = $this->crearRubricaPng();
        $rubricaPath = "firmas/{$usuario->id}.png";
        Storage::disk('local')->put($rubricaPath, $rubrica);
        $usuario->forceFill(['rubrica_path' => $rubricaPath])->save();

        $this->get('/api/user/rubrica')->assertUnauthorized();

        $response = $this->actingAs($usuario, 'sanctum')
            ->get('/api/user/rubrica')
            ->assertOk();

        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertSame('private, no-store', $response->headers->get('Cache-Control'));
    }

    private function crearDocumento(User $usuario, string $estado): Documento
    {
        return Documento::query()->create([
            'user_id' => $usuario->id,
            'codigo' => 'recibo-'.strtolower($estado),
            'tipo' => Documento::TIPO_RECIBO_SUELDO,
            'titulo' => 'Recibo de sueldo',
            'estado_firma' => $estado,
            'requiere_firma' => true,
        ]);
    }

    private function crearRubricaPng(): string
    {
        $rubrica = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAQAAAACCAYAAAB/qH1jAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAEklEQVQImWP8//8/AzJgYkADAGAGAwH1uCooAAAAAElFTkSuQmCC',
            true,
        );
        if ($rubrica === false) {
            self::fail('No se pudo decodificar la rúbrica PNG de prueba.');
        }

        return $rubrica;
    }
}
