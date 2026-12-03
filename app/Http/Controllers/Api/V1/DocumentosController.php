<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentos\FirmarDocumentoRequest;
use App\Models\Documento;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentosController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'tipo' => ['sometimes', Rule::in(['general', Documento::TIPO_RECIBO_SUELDO])],
            'estado_firma' => [
                'sometimes',
                Rule::in([
                    Documento::ESTADO_PENDIENTE,
                    Documento::ESTADO_FIRMADO,
                    Documento::ESTADO_NO_REQUIERE_FIRMA,
                ]),
            ],
        ]);

        $documentos = Documento::query()
            ->where('user_id', $request->user()->id)
            ->when(
                ($filtros['tipo'] ?? null) === 'general',
                fn ($query) => $query->whereIn('tipo', [
                    Documento::TIPO_NOTIFICACION,
                    Documento::TIPO_DOCUMENTO,
                ]),
            )
            ->when(
                ($filtros['tipo'] ?? null) === Documento::TIPO_RECIBO_SUELDO,
                fn ($query) => $query->where('tipo', Documento::TIPO_RECIBO_SUELDO),
            )
            ->when(
                isset($filtros['estado_firma']),
                fn ($query) => $query->where('estado_firma', $filtros['estado_firma']),
            )
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Documento $documento): array => $this->serializar($documento));

        return response()->json(['documentos' => $documentos]);
    }

    public function firmar(
        FirmarDocumentoRequest $request,
        Documento $documento,
        DocumentoService $documentoService,
    ): JsonResponse {
        $usuario = $request->user();
        abort_unless($usuario instanceof User && $documento->user_id === $usuario->id, 404);

        $documento = $documentoService->firmar($documento, $usuario, $request->validated());

        return response()->json(['documento' => $this->serializar($documento)]);
    }

    public function archivo(Request $request, Documento $documento): StreamedResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User && $documento->user_id === $usuario->id, 404);
        abort_unless(
            is_string($documento->archivo_path)
                && $documento->archivo_path !== ''
                && Storage::disk('local')->exists($documento->archivo_path),
            404,
        );

        return Storage::disk('local')->response(
            $documento->archivo_path,
            "recibo-{$documento->id}.pdf",
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(Documento $documento): array
    {
        return [
            'id' => $documento->id,
            'codigo' => $documento->codigo,
            'tipo' => $documento->tipo,
            'titulo' => $documento->titulo,
            'descripcion' => $documento->descripcion,
            'archivo_url' => $documento->archivo_path !== null
                ? route('api.v1.documentos.archivo', $documento)
                : null,
            'periodo' => $documento->periodo,
            'estado_firma' => $documento->estado_firma,
            'requiere_firma' => $documento->requiere_firma,
            'fecha_publicacion' => $documento->fecha_publicacion?->format('Y-m-d'),
            'fecha_vencimiento' => $documento->fecha_vencimiento?->format('Y-m-d'),
            'firmado_at' => $documento->firmado_at?->toIso8601String(),
            'firma_conforme' => $documento->firma_conforme,
            'motivo_disconformidad' => $documento->motivo_disconformidad,
            'codigo_disconformidad' => $documento->codigo_disconformidad,
            'es_ejemplo' => $documento->es_ejemplo,
        ];
    }
}
