<?php

namespace App\Services;

use App\Models\Legajo;
use App\Models\Registro;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RecuperarAccesoService
{
    public function __construct(
        private readonly DiditService $diditService,
        private readonly PasswordReuseGuard $passwordReuseGuard,
        private readonly ClaveFirmaPolicy $claveFirmaPolicy,
    ) {}

    /**
     * @param  array{dni: string, tipo: string, password?: string, clave_firma?: string}  $datos
     */
    public function recuperar(
        array $datos,
        UploadedFile $foto,
        string $ip,
    ): void {
        $dni = ltrim(preg_replace('/\D/', '', $datos['dni']) ?? '', '0');
        $rateKey = 'recuperar-acceso:'.hash_hmac(
            'sha256',
            $dni.'|'.$ip,
            (string) config('app.key'),
        );

        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Superaste el límite de intentos. Volvé a probar más tarde.',
            ], 429));
        }
        RateLimiter::hit($rateKey, 3600);

        $usuarios = User::query()->where('dni', $dni)->limit(2)->get();
        $usuario = $usuarios->count() === 1 ? $usuarios->first() : null;
        $registro = $usuario === null
            ? null
            : Registro::query()
                ->where('user_id', $usuario->id)
                ->whereNotNull('dni_frente_path')
                ->latest('id')
                ->first();

        if (
            $usuario === null
            || $registro === null
            || ! hash_equals(
                $dni,
                ltrim(preg_replace('/\D/', '', (string) $registro->dni) ?? '', '0'),
            )
            || ! Storage::disk('local')->exists($registro->dni_frente_path)
        ) {
            $this->rechazarIdentidad();
        }

        $referencia = Storage::disk('local')->get($registro->dni_frente_path);
        if ($referencia === '') {
            $this->rechazarIdentidad();
        }

        $vendorData = 'recuperacion:usuario:'.$usuario->id;
        $liveness = $this->diditService->verificarLiveness($foto, $vendorData);
        if ($liveness['status'] !== 'Approved') {
            $this->rechazarIdentidad();
        }

        $faceMatch = $this->diditService->verificarFaceMatch(
            $foto,
            $referencia,
            basename($registro->dni_frente_path),
            Storage::disk('local')->mimeType($registro->dni_frente_path) ?: 'image/jpeg',
            $vendorData,
        );
        if ($faceMatch['status'] !== 'Approved') {
            $this->rechazarIdentidad();
        }

        if ($datos['tipo'] === 'password') {
            $this->passwordReuseGuard->resetPassword($usuario, (string) $datos['password']);

            return;
        }

        $legajo = $usuario->leg_numero === null
            ? null
            : Legajo::query()->find($usuario->leg_numero);
        $this->claveFirmaPolicy->assertDoesNotContainPersonalData(
            (string) $datos['clave_firma'],
            $legajo?->leg_fecnac,
            $usuario->dni,
            (string) ($usuario->leg_numero ?? $usuario->legajo ?? ''),
        );

        DB::transaction(function () use ($usuario, $datos): void {
            User::query()
                ->lockForUpdate()
                ->findOrFail($usuario->id)
                ->forceFill(['clave_firma' => (string) $datos['clave_firma']])
                ->save();
        });
    }

    private function rechazarIdentidad(): never
    {
        Log::notice('Falló la verificación de identidad para recuperar el acceso.');

        throw ValidationException::withMessages([
            'dni' => 'No pudimos validar tu identidad. Revisá los datos e intentá nuevamente.',
        ]);
    }
}
