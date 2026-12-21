<?php

namespace Tests\Feature;

use App\Models\SignatureResetRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SignatureResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_elempleado_solicita_y_el_admin_aprueba_un_reset_de_un_uso(): void
    {
        $empleado = User::factory()->create(['role' => 'empleado', 'clave_firma' => '123456']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($empleado, 'sanctum')
            ->postJson('/api/v1/firma-clave/reset-solicitudes', ['reason' => 'Olvidé la clave'])
            ->assertCreated();

        $solicitud = SignatureResetRequest::query()->where('user_id', $empleado->id)->firstOrFail();

        $respuesta = $this->actingAs($admin)
            ->post(route('rrhh.signature-resets.approve', $solicitud));

        $respuesta->assertRedirect();
        $solicitud->refresh();
        $this->assertSame('approved', $solicitud->status);
        $this->assertNotNull($solicitud->expires_at);
        $this->assertTrue(now()->diffInMinutes($solicitud->expires_at) <= 31);

        $token = $respuesta->getSession()->get('reset_link');
        $this->assertIsString($token);
        $token = basename((string) $token);

        $this->get(route('signature-resets.reset-form', $token))->assertOk();
        $this->post(route('signature-resets.reset', $token), ['clave_firma' => '654321'])->assertOk();
        $this->get(route('signature-resets.reset-form', $token))->assertStatus(410);
    }
}
