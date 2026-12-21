<?php

namespace App\Services;

use App\Models\Documento;
use App\Models\DocumentoPublicacion;
use App\Models\FirmaEvidencia;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DocumentoService
{
    public function __construct(private DocumentoPdfSigner $pdfSigner) {}

    public function asignarPublicacionAUsuario(DocumentoPublicacion $publicacion, User $usuario): bool
    {
        if ($usuario->role !== 'empleado' || ! $publicacion->activo) {
            return false;
        }

        $documento = Documento::query()->firstOrCreate(
            [
                'user_id' => $usuario->id,
                'codigo' => $publicacion->codigo,
            ],
            [
                'tipo' => Documento::TIPO_RECIBO_SUELDO,
                'titulo' => $publicacion->titulo,
                'descripcion' => $publicacion->descripcion,
                'periodo' => $publicacion->periodo,
                'estado_firma' => Documento::ESTADO_PENDIENTE,
                'requiere_firma' => $publicacion->requiere_firma,
                'fecha_publicacion' => $publicacion->fecha_publicacion,
                'fecha_vencimiento' => $publicacion->fecha_vencimiento,
                'es_ejemplo' => $publicacion->es_ejemplo,
                'archivo_path' => $publicacion->archivo_path,
            ],
        );

        return $documento->wasRecentlyCreated;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function firmar(Documento $documento, User $usuario, array $datos): Documento
    {
        return DB::transaction(function () use ($documento, $usuario, $datos): Documento {
            $this->validarClaveFirma($usuario, $datos);

            $documento = Documento::query()
                ->where('user_id', $usuario->id)
                ->lockForUpdate()
                ->findOrFail($documento->id);

            if ($documento->estado_firma === Documento::ESTADO_FIRMADO) {
                return $documento;
            }

            $disk = Storage::disk('local');
            $firmadoAt = now();
            $conforme = array_key_exists('conforme', $datos) ? (bool) $datos['conforme'] : true;
            $codigoDisconformidad = $conforme ? null : ($datos['codigo_disconformidad'] ?? null);

            $firmaBytes = $this->resolverRubricaBytes($usuario, $datos, $disk);
            $firmaPath = "documentos/{$usuario->id}/firmas/{$documento->id}.png";
            if (! $disk->put($firmaPath, $firmaBytes)) {
                throw ValidationException::withMessages([
                    'firma' => 'No se pudo guardar la rúbrica de la firma.',
                ]);
            }

            if (
                ! is_string($documento->archivo_path)
                || $documento->archivo_path === ''
                || ! $disk->exists($documento->archivo_path)
            ) {
                throw ValidationException::withMessages([
                    'archivo' => 'No se encuentra el PDF original para generar la copia firmada.',
                ]);
            }

            $archivoFirmadoPath = "documentos/{$usuario->id}/firmados/{$documento->id}.pdf";
            $pdfFirmado = $this->pdfSigner->estampar(
                $disk->path($documento->archivo_path),
                $disk->path($firmaPath),
                $usuario,
                [
                    'conforme' => $conforme,
                    'codigo_disconformidad' => $codigoDisconformidad,
                ],
                $firmadoAt,
            );

            if (! $disk->put($archivoFirmadoPath, $pdfFirmado)) {
                throw ValidationException::withMessages([
                    'archivo' => 'No se pudo guardar el PDF firmado en el almacenamiento.',
                ]);
            }

            $documento->forceFill([
                'estado_firma' => Documento::ESTADO_FIRMADO,
                'firmado_at' => $firmadoAt,
                'firma_conforme' => $conforme,
                'motivo_disconformidad' => null,
                'codigo_disconformidad' => $codigoDisconformidad,
                'firma_path' => $firmaPath,
                'archivo_firmado_path' => $archivoFirmadoPath,
            ])->save();

            FirmaEvidencia::query()->firstOrCreate(
                [
                    'documento_id' => $documento->id,
                    'user_id' => $usuario->id,
                ],
                [
                    'push_notification_id' => $documento->push_notification_id,
                    'token' => Str::random(64),
                    'conforme' => $conforme,
                    'codigo_disconformidad' => $codigoDisconformidad,
                    'motivo_disconformidad' => $conforme ? null : ($datos['motivo_disconformidad'] ?? null),
                    'pdf_original_hash' => hash('sha256', $disk->get($documento->archivo_path)),
                    'pdf_firmado_hash' => hash('sha256', $pdfFirmado),
                    'firma_path' => $firmaPath,
                    'pdf_original_path' => $documento->archivo_path,
                    'pdf_firmado_path' => $archivoFirmadoPath,
                    'firmado_at' => $firmadoAt,
                    'ip' => is_string($datos['_ip'] ?? null) ? substr($datos['_ip'], 0, 45) : null,
                    'dispositivo' => is_string($datos['_dispositivo'] ?? null) ? substr($datos['_dispositivo'], 0, 500) : null,
                ],
            );

            return $documento;
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function validarClaveFirma(User $usuario, array $datos): void
    {
        $lockKey = 'signature-lock:'.$usuario->id;
        $failuresKey = 'signature-failures:'.$usuario->id;

        if (Cache::has($lockKey)) {
            throw ValidationException::withMessages([
                'clave_firma' => 'La clave de firma está bloqueada temporalmente por intentos fallidos.',
            ]);
        }

        $clave = $datos['clave_firma'] ?? null;
        $claveActiva = is_string($usuario->clave_firma) && $usuario->clave_firma !== '';

        if (! is_string($clave) || preg_match('/^\d{6}$/', $clave) !== 1 || ! $claveActiva
            || ! Hash::check($clave, $usuario->clave_firma)) {
            $fallos = (int) Cache::get($failuresKey, 0) + 1;
            if ($fallos >= 5) {
                Cache::forget($failuresKey);
                Cache::put($lockKey, true, now()->addMinutes(30));
                throw ValidationException::withMessages([
                    'clave_firma' => 'La clave de firma fue bloqueada por 30 minutos tras 5 intentos fallidos.',
                ]);
            }

            Cache::put($failuresKey, $fallos, now()->addMinutes(30));
            throw ValidationException::withMessages([
                'clave_firma' => 'La clave de firma no es válida.',
            ]);
        }

        Cache::forget($failuresKey);
        Cache::forget($lockKey);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resolverRubricaBytes(User $usuario, array $datos, Filesystem $disk): string
    {
        $bytes = null;

        if (is_string($datos['rubrica'] ?? null) && trim($datos['rubrica']) !== '') {
            $clean = preg_replace('/^data:image\/[a-zA-Z0-9+.-]+;base64,/i', '', trim($datos['rubrica'])) ?? '';
            $decoded = base64_decode($clean, true);
            if ($decoded !== false && $decoded !== '') {
                $bytes = $decoded;
                $userRubricaPath = "firmas/{$usuario->id}.png";
                if ($disk->put($userRubricaPath, $this->normalizarPng($bytes))) {
                    $usuario->forceFill(['rubrica_path' => $userRubricaPath])->save();
                }
            }
        }

        if ($bytes === null) {
            $rubricaPath = $usuario->rubrica_path;
            if (! is_string($rubricaPath) || $rubricaPath === '' || ! $disk->exists($rubricaPath)) {
                throw ValidationException::withMessages([
                    'firma' => 'Es obligatorio tener una rúbrica registrada para firmar.',
                ]);
            }
            $bytes = $disk->get($rubricaPath);
        }

        if (! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages([
                'firma' => 'La rúbrica registrada está vacía o es inválida.',
            ]);
        }

        return $this->normalizarPng($bytes);
    }

    private function normalizarPng(string $bytes): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            return $bytes;
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            throw ValidationException::withMessages([
                'firma' => 'La rúbrica no es una imagen válida.',
            ]);
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $dst = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopy($dst, $src, 0, 0, 0, 0, $width, $height);

        ob_start();
        imagepng($dst);
        $png = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return is_string($png) && $png !== '' ? $png : $bytes;
    }
}
