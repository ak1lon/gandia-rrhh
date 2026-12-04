<?php

namespace App\Services;

use App\Models\Documento;
use App\Models\DocumentoPublicacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
            $documento = Documento::query()
                ->where('user_id', $usuario->id)
                ->lockForUpdate()
                ->findOrFail($documento->id);

            if (! $documento->requiere_firma || $documento->estado_firma !== Documento::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'documento' => 'El documento ya no está pendiente de firma.',
                ]);
            }

            $claveFirmaHash = $usuario->getRawOriginal('clave_firma');
            if (! is_string($claveFirmaHash) || $claveFirmaHash === '') {
                throw ValidationException::withMessages([
                    'clave_firma' => 'No hay una clave de firma activa configurada.',
                ]);
            }
            if (! Hash::check((string) $datos['clave_firma'], $claveFirmaHash)) {
                throw ValidationException::withMessages([
                    'clave_firma' => 'La clave de firma es incorrecta.',
                ]);
            }

            $rubricaPath = $usuario->rubrica_path;
            if (
                ! is_string($rubricaPath)
                || $rubricaPath === ''
                || ! Storage::disk('local')->exists($rubricaPath)
            ) {
                throw ValidationException::withMessages([
                    'firma' => 'No hay una rúbrica registrada para firmar.',
                ]);
            }

            $disk = Storage::disk('local');
            $firmaBytes = $disk->get($rubricaPath);
            $informacionImagen = getimagesizefromstring($firmaBytes);
            if (
                ! str_starts_with($firmaBytes, "\x89PNG\r\n\x1a\n")
                || $informacionImagen === false
                || ($informacionImagen['mime'] ?? null) !== 'image/png'
            ) {
                throw ValidationException::withMessages([
                    'firma' => 'La rúbrica registrada no es una imagen PNG válida.',
                ]);
            }

            $firmaPath = "documentos/{$usuario->id}/firmas/{$documento->id}.png";
            if (
                is_string($documento->archivo_path)
                && $documento->archivo_path !== ''
                && ! $disk->exists($documento->archivo_path)
            ) {
                throw ValidationException::withMessages([
                    'archivo' => 'No se encuentra el PDF original para generar la copia firmada.',
                ]);
            }

            $firmadoAt = now();
            if (! $disk->put($firmaPath, $firmaBytes)) {
                throw ValidationException::withMessages([
                    'firma' => 'No se pudo guardar la firma. Intentá nuevamente.',
                ]);
            }

            $archivoFirmadoPath = null;
            if (is_string($documento->archivo_path) && $documento->archivo_path !== '') {
                $archivoFirmadoPath = "documentos/{$usuario->id}/firmados/{$documento->id}.pdf";
                $pdfFirmado = $this->pdfSigner->estampar(
                    $disk->path($documento->archivo_path),
                    $disk->path($firmaPath),
                    $usuario,
                    $datos,
                    $firmadoAt,
                );

                if (! $disk->put($archivoFirmadoPath, $pdfFirmado)) {
                    throw ValidationException::withMessages([
                        'archivo' => 'No se pudo guardar el PDF firmado. Intentá nuevamente.',
                    ]);
                }
            }

            $documento->forceFill([
                'estado_firma' => Documento::ESTADO_FIRMADO,
                'firmado_at' => $firmadoAt,
                'firma_conforme' => (bool) $datos['conforme'],
                'motivo_disconformidad' => null,
                'codigo_disconformidad' => $datos['conforme']
                    ? null
                    : $datos['codigo_disconformidad'],
                'firma_path' => $firmaPath,
                'archivo_firmado_path' => $archivoFirmadoPath,
            ])->save();

            return $documento;
        });
    }
}
