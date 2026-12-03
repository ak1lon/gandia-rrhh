<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReciboSueldoDistribucionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_uploads_one_pdf_for_registered_employees_once_per_period(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->count(2)->create(['role' => 'empleado']);

        $payload = [
            'periodo' => '11/2026',
            'archivo' => UploadedFile::fake()->create('recibo.pdf', 1, 'application/pdf'),
        ];

        $this->from(route('rrhh.recibos'))
            ->actingAs($admin)
            ->post(route('rrhh.recibos.store'), $payload)
            ->assertRedirect(route('rrhh.recibos'))
            ->assertSessionHas('status', 'Recibo publicado y asignado a 2 cuentas actuales. Las futuras cuentas de empleados lo recibirán al registrarse.');

        $documentos = Documento::query()->orderBy('user_id')->get();

        $this->assertCount(2, $documentos);
        $this->assertSame(
            [Documento::ESTADO_PENDIENTE, Documento::ESTADO_PENDIENTE],
            $documentos->pluck('estado_firma')->all(),
        );
        $this->assertSame(['11/2026', '11/2026'], $documentos->pluck('periodo')->all());
        $this->assertSame(
            $documentos->first()->archivo_path,
            $documentos->last()->archivo_path,
        );
        Storage::disk('local')->assertExists($documentos->first()->archivo_path);

        $this->actingAs($admin)
            ->post(route('rrhh.recibos.store'), $payload)
            ->assertRedirect(route('rrhh.recibos'))
            ->assertSessionHasErrors('periodo');

        $this->assertSame(2, Documento::query()->count());
    }

    public function test_admin_can_publish_before_any_employee_has_registered(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('rrhh.recibos.store'), [
                'periodo' => '11/2026',
                'archivo' => UploadedFile::fake()->create('recibo.pdf', 1, 'application/pdf'),
            ])
            ->assertRedirect(route('rrhh.recibos'))
            ->assertSessionHas('status', 'Recibo publicado y asignado a 0 cuentas actuales. Las futuras cuentas de empleados lo recibirán al registrarse.');

        $this->assertDatabaseCount('documento_publicaciones', 1);
        $this->assertDatabaseCount('documentos', 0);
    }

    public function test_employee_cannot_publish_receipts(): void
    {
        Storage::fake('local');
        $empleado = User::factory()->create(['role' => 'empleado']);

        $this->actingAs($empleado)
            ->post(route('rrhh.recibos.store'), [
                'periodo' => '11/2026',
                'archivo' => UploadedFile::fake()->create('recibo.pdf', 1, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('documentos', 0);
    }

    public function test_employee_can_only_open_their_own_receipt_pdf(): void
    {
        Storage::fake('local');
        $empleado = User::factory()->create(['clave_firma' => '123456']);
        $otroEmpleado = User::factory()->create();
        $path = 'documentos/recibos/noviembre.pdf';
        $rubricaPath = "firmas/{$empleado->id}.png";
        Storage::disk('local')->put($path, "%PDF-1.4\ncontenido ficticio");
        Storage::disk('local')->put($rubricaPath, "\x89PNG\r\n\x1a\n");
        $empleado->forceFill(['rubrica_path' => $rubricaPath])->save();
        $documento = Documento::query()->create([
            'user_id' => $empleado->id,
            'codigo' => 'recibo-sueldo-11-2026',
            'tipo' => Documento::TIPO_RECIBO_SUELDO,
            'titulo' => 'Recibo de haberes · 11/2026',
            'periodo' => '11/2026',
            'estado_firma' => Documento::ESTADO_PENDIENTE,
            'requiere_firma' => true,
            'archivo_path' => $path,
        ]);

        $this->actingAs($empleado, 'sanctum')
            ->getJson('/api/v1/documentos')
            ->assertOk()
            ->assertJsonPath('documentos.0.archivo_url', route('api.v1.documentos.archivo', $documento));

        $this->actingAs($empleado, 'sanctum')
            ->get(route('api.v1.documentos.archivo', $documento))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->actingAs($empleado, 'sanctum')
            ->postJson("/api/v1/documentos/{$documento->id}/firma", [
                'clave_firma' => '123456',
                'conforme' => true,
            ])
            ->assertOk()
            ->assertJsonPath('documento.estado_firma', Documento::ESTADO_FIRMADO);

        $this->actingAs($otroEmpleado, 'sanctum')
            ->get(route('api.v1.documentos.archivo', $documento))
            ->assertNotFound();
    }
}
