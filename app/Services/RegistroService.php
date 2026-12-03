<?php

namespace App\Services;

use App\Exceptions\DiditUnavailableException;
use App\Exceptions\DiditVerificationException;
use App\Models\DocumentoPublicacion;
use App\Models\Legajo;
use App\Models\Registro;
use App\Models\User;
use App\Support\CatalogoBejerman;
use App\Support\DiditMotivoMapper;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RegistroService
{
    public function __construct(
        private readonly DiditService $diditService,
        private readonly DiditMotivoMapper $motivoMapper,
        private readonly PasswordReuseGuard $passwordReuseGuard,
        private readonly ClaveFirmaPolicy $claveFirmaPolicy,
        private readonly DocumentoService $documentoService,
    ) {}

    public function buscarLegajo(int $legNumero): ?Legajo
    {
        return Legajo::query()->find($legNumero);
    }

    public function legajoYaRegistrado(int $legNumero): bool
    {
        return User::query()->where('leg_numero', $legNumero)->exists();
    }

    public function normalizarDni(?string $dni): string
    {
        return ltrim(preg_replace('/\D/', '', (string) $dni) ?? '', '0');
    }

    public function iniciar(int $legNumero, ?string $dni = null): Registro
    {
        $legajo = $this->legajoHabilitado($legNumero);

        $dniLegajo = $this->normalizarDni($legajo->leg_numdoc);
        if ($dniLegajo === '' || ($dni !== null && ! hash_equals($dniLegajo, $this->normalizarDni($dni)))) {
            throw ValidationException::withMessages(['dni' => 'El DNI ingresado no coincide con el legajo.']);
        }

        return Registro::query()->updateOrCreate(
            ['leg_numero' => $legNumero, 'estado' => Registro::ESTADO_EN_CURSO],
            ['dni' => $dniLegajo, 'paso_actual' => 2],
        );
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function guardarDatosPersonales(Registro $registro, array $datos): Registro
    {
        $this->asegurarEnCurso($registro);

        $registro->fill([
            'genero' => $datos['genero'] ?? null,
            'domicilio' => $datos['domicilio'] ?? null,
            'localidad' => $datos['localidad'] ?? null,
            'codigo_postal' => $datos['codigo_postal'],
            'provincia' => $datos['provincia'] ?? null,
            'telefono' => $datos['telefono'],
            'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
            'email' => mb_strtolower($datos['email']),
            'paso_actual' => 5,
        ])->save();

        return $registro;
    }

    public function verificarDocumentoDni(Registro $registro, UploadedFile $frente, UploadedFile $dorso): Registro
    {
        $this->asegurarEnCurso($registro);

        $rateKey = "didit-dni:{$registro->id}";
        $maxAttempts = (int) config('services.didit.rate_limit_per_hour', 5);

        if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $minutos = max(1, (int) ceil($seconds / 60));

            throw new HttpResponseException(response()->json([
                'message' => "Superaste el límite de {$maxAttempts} intentos de verificación por hora. Volvé a intentar en {$minutos} min.",
                'verificado' => false,
                'motivo' => 'limite_intentos',
                'reintentar' => false,
                'retry_after_seconds' => $seconds,
            ], 429));
        }

        $dir = "registros/{$registro->id}";
        $frentePath = $frente->store($dir, 'local');
        $dorsoPath = $dorso->store($dir, 'local');

        try {
            $resultado = $this->diditService->verificarDocumento(
                $frente,
                $dorso,
                "registro:{$registro->id}:legajo:{$registro->leg_numero}",
            );
        } catch (DiditUnavailableException $e) {
            Log::warning('Didit no disponible al verificar DNI', [
                'registro_id' => $registro->id,
                'mensaje' => $e->getMessage(),
            ]);

            throw new HttpResponseException(response()->json([
                'message' => $e->getMessage(),
                'errors' => ['dni_frente' => [$e->getMessage()]],
                'verificado' => false,
                'motivo' => 'servicio_no_disponible',
                'reintentar' => true,
            ], 503));
        }

        RateLimiter::hit($rateKey, 3600);

        $status = $resultado['status'];
        $calidad = [
            'frente' => $resultado['calidad_frente'],
            'dorso' => $resultado['calidad_dorso'],
        ];

        $registro->fill([
            'dni_frente_path' => $frentePath ?: null,
            'dni_dorso_path' => $dorsoPath ?: null,
            'didit_request_id' => $resultado['request_id'],
            'didit_status' => $status,
            'didit_payload' => $resultado['raw'],
        ])->save();

        Log::info('Resultado de verificación de DNI con Didit', [
            'registro_id' => $registro->id,
            'request_id' => $resultado['request_id'],
            'status' => $status,
            'http_status' => $resultado['http_status'],
            'error_code' => $resultado['error_code'],
            'warnings' => array_map(
                static fn (array $w): array => [
                    'risk' => $w['risk'],
                    'log_type' => $w['log_type'],
                    'short_description' => $w['short_description'],
                ],
                $resultado['warnings'],
            ),
            'calidad_frente' => $resultado['calidad_frente'],
            'calidad_dorso' => $resultado['calidad_dorso'],
        ]);

        if ($status === 'In Review') {
            $registro->forceFill(['estado' => Registro::ESTADO_REVISION_PENDIENTE])->save();

            throw new DiditVerificationException(
                motivo: DiditMotivoMapper::MOTIVO_REVISION_MANUAL,
                campo: 'ambos',
                mensajes: ['Tu documento quedó pendiente de revisión manual por RRHH. Te notificaremos cuando sea validado.'],
                calidad: $calidad,
                reintentar: false,
                accion: 'esperar_revision',
            );
        }

        if ($status !== 'Approved') {
            $mapeado = $this->motivoMapper->mapear($resultado);

            throw new DiditVerificationException(
                motivo: $mapeado['motivo'],
                campo: $mapeado['campo'],
                mensajes: $mapeado['mensajes'],
                calidad: $mapeado['calidad'],
                reintentar: true,
                accion: $mapeado['accion'],
            );
        }

        $numeroBruto = strtoupper(trim((string) $resultado['numero_documento']));
        $esRespuestaSandbox = str_starts_with((string) config('services.didit.api_key'), 'sk_test_')
            && str_starts_with($numeroBruto, 'SANDBOX');

        $dniExtraido = $this->normalizarDni($resultado['numero_documento']);
        if (! $esRespuestaSandbox && ($dniExtraido === '' || ! hash_equals($this->normalizarDni($registro->dni), $dniExtraido))) {
            throw new DiditVerificationException(
                motivo: DiditMotivoMapper::MOTIVO_DNI_NO_COINCIDE,
                campo: 'dni_frente',
                mensajes: ['El número de DNI de la foto no coincide con el titular del legajo.'],
                calidad: $calidad,
                reintentar: true,
                accion: 'verificar_titular',
            );
        }

        $registro->forceFill([
            'estado' => Registro::ESTADO_EN_CURSO,
            'paso_actual' => 4,
        ])->save();

        return $registro;
    }

    /**
     * @return array<string, mixed>
     */
    public function estadoDni(Registro $registro): array
    {
        return [
            'registro_id' => $registro->id,
            'paso_actual' => $registro->paso_actual,
            'estado' => $registro->estado,
            'didit_status' => $registro->didit_status,
            'verificado' => $registro->didit_status === 'Approved' && $registro->paso_actual >= 4,
            'dni_frente_cargado' => ! empty($registro->dni_frente_path),
            'dni_dorso_cargado' => ! empty($registro->dni_dorso_path),
        ];
    }

    public function guardarBiometria(Registro $registro, UploadedFile $foto): Registro
    {
        $this->asegurarEnCurso($registro);

        if ($registro->didit_status !== 'Approved') {
            throw ValidationException::withMessages([
                'dni' => 'Debés completar y aprobar la verificación del DNI antes de cargar la biometría.',
            ]);
        }

        if (empty($registro->dni_frente_path) || ! Storage::disk('local')->exists($registro->dni_frente_path)) {
            throw ValidationException::withMessages([
                'dni' => 'No se encontró la imagen del frente del DNI para comparar tu rostro. Repetí la verificación del DNI.',
            ]);
        }

        $rateKey = "didit-biometria:{$registro->id}";
        $maxAttempts = (int) config('services.didit.rate_limit_per_hour', 5);

        if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $minutos = max(1, (int) ceil($seconds / 60));

            throw new HttpResponseException(response()->json([
                'message' => "Superaste el límite de {$maxAttempts} intentos de verificación biométrica por hora. Volvé a intentar en {$minutos} min.",
                'verificado' => false,
                'motivo' => 'limite_intentos',
                'reintentar' => false,
                'retry_after_seconds' => $seconds,
            ], 429));
        }

        $path = $foto->store("registros/{$registro->id}", 'local');
        if ($path === false) {
            throw ValidationException::withMessages([
                'foto_biometrica' => 'No se pudo almacenar la imagen biométrica. Intentá nuevamente.',
            ]);
        }

        $vendorData = "registro:{$registro->id}:legajo:{$registro->leg_numero}";

        try {
            $liveness = $this->diditService->verificarLiveness($foto, $vendorData);
        } catch (DiditUnavailableException $e) {
            Log::warning('Didit no disponible al verificar liveness biométrico', [
                'registro_id' => $registro->id,
                'mensaje' => $e->getMessage(),
            ]);

            throw new HttpResponseException(response()->json([
                'message' => $e->getMessage(),
                'errors' => ['foto_biometrica' => [$e->getMessage()]],
                'verificado' => false,
                'motivo' => 'servicio_no_disponible',
                'reintentar' => true,
            ], 503));
        }

        $diditPayload = is_array($registro->didit_payload) ? $registro->didit_payload : [];

        if ($liveness['status'] !== 'Approved') {
            RateLimiter::hit($rateKey, 3600);

            $diditPayload['biometria'] = [
                'liveness' => $liveness['raw'],
            ];

            $registro->forceFill([
                'foto_biometrica_path' => $path,
                'biometria_validada' => false,
                'didit_payload' => $diditPayload,
            ])->save();

            Log::info('Resultado de liveness biométrico con Didit', [
                'registro_id' => $registro->id,
                'request_id' => $liveness['request_id'],
                'status' => $liveness['status'],
                'score' => $liveness['score'],
                'http_status' => $liveness['http_status'],
                'error_code' => $liveness['error_code'],
            ]);

            if ($liveness['status'] === 'In Review') {
                $registro->forceFill(['estado' => Registro::ESTADO_REVISION_PENDIENTE])->save();

                throw new DiditVerificationException(
                    motivo: DiditMotivoMapper::MOTIVO_REVISION_MANUAL,
                    campo: 'foto_biometrica',
                    mensajes: ['Tu verificación biométrica quedó pendiente de revisión manual por RRHH. Te notificaremos cuando sea validada.'],
                    calidad: ['selfie' => ['score' => $liveness['score'], 'face_quality' => $liveness['face_quality'], 'face_luminance' => $liveness['face_luminance']]],
                    reintentar: false,
                    accion: 'esperar_revision',
                );
            }

            $mapeado = $this->motivoMapper->mapearLiveness($liveness);

            throw new DiditVerificationException(
                motivo: $mapeado['motivo'],
                campo: $mapeado['campo'],
                mensajes: $mapeado['mensajes'],
                calidad: $mapeado['calidad'],
                reintentar: true,
                accion: $mapeado['accion'],
            );
        }

        $refBytes = Storage::disk('local')->get($registro->dni_frente_path);
        if (! is_string($refBytes) || $refBytes === '') {
            throw ValidationException::withMessages([
                'dni' => 'No se pudo leer la imagen del frente del DNI para comparar tu rostro. Repetí la verificación del DNI.',
            ]);
        }

        $refMime = Storage::disk('local')->mimeType($registro->dni_frente_path) ?: 'image/jpeg';

        try {
            $faceMatch = $this->diditService->verificarFaceMatch(
                $foto,
                $refBytes,
                basename($registro->dni_frente_path),
                $refMime,
                $vendorData,
            );
        } catch (DiditUnavailableException $e) {
            Log::warning('Didit no disponible al verificar face match biométrico', [
                'registro_id' => $registro->id,
                'mensaje' => $e->getMessage(),
            ]);

            throw new HttpResponseException(response()->json([
                'message' => $e->getMessage(),
                'errors' => ['foto_biometrica' => [$e->getMessage()]],
                'verificado' => false,
                'motivo' => 'servicio_no_disponible',
                'reintentar' => true,
            ], 503));
        }

        RateLimiter::hit($rateKey, 3600);

        $diditPayload['biometria'] = [
            'liveness' => $liveness['raw'],
            'face_match' => $faceMatch['raw'],
        ];

        $registro->forceFill([
            'foto_biometrica_path' => $path,
            'didit_payload' => $diditPayload,
        ])->save();

        Log::info('Resultado de verificación biométrica con Didit', [
            'registro_id' => $registro->id,
            'liveness_request_id' => $liveness['request_id'],
            'liveness_status' => $liveness['status'],
            'liveness_score' => $liveness['score'],
            'face_match_request_id' => $faceMatch['request_id'],
            'face_match_status' => $faceMatch['status'],
            'face_match_score' => $faceMatch['score'],
            'http_status' => $faceMatch['http_status'],
            'error_code' => $faceMatch['error_code'],
        ]);

        if ($faceMatch['status'] === 'In Review') {
            $registro->forceFill([
                'biometria_validada' => false,
                'estado' => Registro::ESTADO_REVISION_PENDIENTE,
            ])->save();

            throw new DiditVerificationException(
                motivo: DiditMotivoMapper::MOTIVO_REVISION_MANUAL,
                campo: 'foto_biometrica',
                mensajes: ['Tu verificación biométrica quedó pendiente de revisión manual por RRHH. Te notificaremos cuando sea validada.'],
                calidad: ['face_match' => ['score' => $faceMatch['score']]],
                reintentar: false,
                accion: 'esperar_revision',
            );
        }

        if ($faceMatch['status'] !== 'Approved') {
            $registro->forceFill(['biometria_validada' => false])->save();

            $mapeado = $this->motivoMapper->mapearFaceMatch($faceMatch);

            throw new DiditVerificationException(
                motivo: $mapeado['motivo'],
                campo: $mapeado['campo'],
                mensajes: $mapeado['mensajes'],
                calidad: $mapeado['calidad'],
                reintentar: true,
                accion: $mapeado['accion'],
            );
        }

        $registro->forceFill([
            'foto_biometrica_path' => $path,
            'biometria_validada' => true,
            'estado' => Registro::ESTADO_EN_CURSO,
            'paso_actual' => 5,
        ])->save();

        return $registro;
    }

    public function confirmar(
        Registro $registro,
        string $email,
        string $password,
        string $claveFirma,
        string $rubricaBase64,
    ): User {
        $rubricaBytes = $this->decodificarRubricaPng($rubricaBase64);

        return DB::transaction(function () use ($registro, $email, $password, $claveFirma, $rubricaBytes): User {
            $registro = Registro::query()->lockForUpdate()->findOrFail($registro->getKey());
            $this->asegurarEnCurso($registro);

            $legajo = $this->legajoHabilitado($registro->leg_numero);
            $this->claveFirmaPolicy->assertDoesNotContainPersonalData(
                $claveFirma,
                $legajo->leg_fecnac,
                $registro->dni,
                (string) $registro->leg_numero,
            );
            $this->passwordReuseGuard->assertNotReused($password);

            $seccion = CatalogoBejerman::seccion($legajo->sec_codigo);
            $user = User::query()->create([
                'name' => $legajo->nombre_completo,
                'email' => mb_strtolower($email),
                'password' => $password,
                'clave_firma' => $claveFirma,
                'role' => 'empleado',
                'legajo' => (string) $legajo->leg_numero,
                'leg_numero' => $legajo->leg_numero,
                'cargo_sap' => CatalogoBejerman::cargo($legajo->car_codigo),
                'seccion' => $seccion,
                'empresa' => User::empresaDesdeSeccion($seccion),
                'dni' => $registro->dni,
                'celular' => $registro->telefono,
            ]);

            $rubricaPath = "firmas/{$user->id}.png";
            if (! Storage::disk('local')->put($rubricaPath, $rubricaBytes)) {
                throw ValidationException::withMessages([
                    'rubrica' => 'No se pudo almacenar la rúbrica.',
                ]);
            }
            $user->forceFill(['rubrica_path' => $rubricaPath])->save();

            DocumentoPublicacion::query()
                ->where('activo', true)
                ->each(fn (DocumentoPublicacion $publicacion) => $this->documentoService
                    ->asignarPublicacionAUsuario($publicacion, $user));

            $registro->forceFill([
                'email' => $user->email,
                'estado' => Registro::ESTADO_COMPLETADO,
                'user_id' => $user->id,
            ])->save();

            return $user;
        });
    }

    private function decodificarRubricaPng(string $rawBase64): string
    {
        $clean = preg_replace('/^data:image\/png;base64,/i', '', trim($rawBase64)) ?? '';
        $bytes = base64_decode($clean, true);

        if ($bytes === false || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw ValidationException::withMessages([
                'rubrica' => 'La rúbrica enviada no es una imagen PNG válida.',
            ]);
        }

        return $bytes;
    }

    private function legajoHabilitado(int $legNumero): Legajo
    {
        $legajo = $this->buscarLegajo($legNumero);

        if ($legajo === null || ! $legajo->estaActivo()) {
            throw ValidationException::withMessages(['leg_numero' => 'El legajo no existe o no se encuentra activo.']);
        }

        if ($this->legajoYaRegistrado($legNumero)) {
            throw ValidationException::withMessages(['leg_numero' => 'Este legajo ya tiene un usuario creado.']);
        }

        return $legajo;
    }

    private function asegurarEnCurso(Registro $registro): void
    {
        if (! $registro->estaEnCurso()) {
            throw ValidationException::withMessages(['registro' => 'El registro ya fue completado.']);
        }
    }
}
