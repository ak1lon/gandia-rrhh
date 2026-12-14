<?php

namespace App\Services;

use App\Models\Documento;
use App\Models\DocumentoPublicacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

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

            if ($documento->estado_firma === Documento::ESTADO_FIRMADO) {
                return $documento;
            }

            $disk = Storage::disk('local');
            $firmadoAt = now();
            $conforme = array_key_exists('conforme', $datos) ? (bool) $datos['conforme'] : true;
            $codigoDisconformidad = $conforme ? null : ($datos['codigo_disconformidad'] ?? null);

            $firmaPath = null;
            $rubricaPath = $usuario->rubrica_path;
            if (is_string($rubricaPath) && $rubricaPath !== '' && $disk->exists($rubricaPath)) {
                $firmaBytes = $disk->get($rubricaPath);
                if (is_string($firmaBytes) && $firmaBytes !== '') {
                    $candidateFirmaPath = "documentos/{$usuario->id}/firmas/{$documento->id}.png";
                    if ($disk->put($candidateFirmaPath, $firmaBytes)) {
                        $firmaPath = $candidateFirmaPath;
                    }
                }
            }

            $archivoFirmadoPath = null;
            if (
                is_string($documento->archivo_path)
                && $documento->archivo_path !== ''
                && $disk->exists($documento->archivo_path)
            ) {
                try {
                    $candidatePdfPath = "documentos/{$usuario->id}/firmados/{$documento->id}.pdf";
                    $pdfFirmado = $this->pdfSigner->estampar(
                        $disk->path($documento->archivo_path),
                        $firmaPath !== null ? $disk->path($firmaPath) : null,
                        $usuario,
                        [
                            'conforme' => $conforme,
                            'codigo_disconformidad' => $codigoDisconformidad,
                        ],
                        $firmadoAt,
                    );

                    if ($disk->put($candidatePdfPath, $pdfFirmado)) {
                        $archivoFirmadoPath = $candidatePdfPath;
                    }
                } catch (\Throwable $e) {
                    Log::warning('No se pudo estampar el sello en el PDF al firmar (MVP fallback)', [
                        'documento_id' => $documento->id,
                        'user_id' => $usuario->id,
                        'error' => $e->getMessage(),
                    ]);
                }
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

            return $documento;
        });
    }
}
