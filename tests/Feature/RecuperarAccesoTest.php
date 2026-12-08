<?php

namespace Tests\Feature;

use App\Models\Registro;
use App\Models\User;
use App\Services\DiditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

class RecuperarAccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_recupera_la_contrasena_con_identidad_verificada_y_revoca_sesiones(): void
    {
        Storage::fake('local');
        $usuario = User::factory()->create(['dni' => '12345678']);
        $rutaDni = 'registros/1/dni-frente.jpg';
        Storage::disk('local')->put($rutaDni, 'imagen de referencia');
        $this->crearRegistro($usuario, $rutaDni);
        $token = $usuario->createToken('sesion-activa')->accessToken;
        $hashAnterior = $usuario->getRawOriginal('password');
        $this->mockDiditAprobado();

        $response = $this->post('/api/v1/auth/recover-access', [
            'dni' => '12345678',
            'tipo' => 'password',
            'password' => 'NuevaClaveSegura2026!',
            'password_confirmation' => 'NuevaClaveSegura2026!',
            'foto_biometrica' => UploadedFile::fake()->image('selfie.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('message', 'Contraseña actualizada. Iniciá sesión con tu nueva contraseña.');
        $this->assertTrue(Hash::check('NuevaClaveSegura2026!', $usuario->fresh()->password));
        $this->assertDatabaseHas('password_histories', [
            'user_id' => $usuario->id,
            'password_hash' => $hashAnterior,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->id]);
    }

    public function test_no_cambia_la_contrasena_si_la_validacion_biometrica_falla(): void
    {
        Storage::fake('local');
        $usuario = User::factory()->create(['dni' => '12345678']);
        $rutaDni = 'registros/1/dni-frente.jpg';
        Storage::disk('local')->put($rutaDni, 'imagen de referencia');
        $this->crearRegistro($usuario, $rutaDni);
        $hashAnterior = $usuario->getRawOriginal('password');
        $this->mock(DiditService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('verificarLiveness')->once()->andReturn(['status' => 'Declined']);
            $mock->shouldNotReceive('verificarFaceMatch');
        });

        $response = $this->post('/api/v1/auth/recover-access', [
            'dni' => '12345678',
            'tipo' => 'password',
            'password' => 'OtraClaveSegura2026!',
            'password_confirmation' => 'OtraClaveSegura2026!',
            'foto_biometrica' => UploadedFile::fake()->image('selfie.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('dni');
        $this->assertSame($hashAnterior, $usuario->fresh()->getRawOriginal('password'));
        $this->assertDatabaseCount('password_histories', 0);
    }

    private function crearRegistro(User $usuario, string $rutaDni): void
    {
        Registro::query()->create([
            'leg_numero' => 1001,
            'dni' => $usuario->dni,
            'paso_actual' => 5,
            'estado' => Registro::ESTADO_COMPLETADO,
            'user_id' => $usuario->id,
            'dni_frente_path' => $rutaDni,
        ]);
    }

    private function mockDiditAprobado(): void
    {
        $this->mock(DiditService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('verificarLiveness')->once()->andReturn(['status' => 'Approved']);
            $mock->shouldReceive('verificarFaceMatch')->once()->andReturn(['status' => 'Approved']);
        });
    }
}
