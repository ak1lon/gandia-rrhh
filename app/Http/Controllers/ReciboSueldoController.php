<?php

namespace App\Http\Controllers;

use App\Models\DocumentoPublicacion;
use App\Models\User;
use App\Services\DocumentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ReciboSueldoController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('rrhh.recibos', [
            'cantidadUsuarios' => User::query()->where('role', 'empleado')->count(),
        ]);
    }

    public function store(Request $request, DocumentoService $documentoService): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'periodo' => ['required', 'string', 'regex:~^(0[1-9]|1[0-2])/[0-9]{4}$~'],
            'archivo' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $periodo = $validated['periodo'];
        $codigo = 'recibo-sueldo-'.str_replace('/', '-', $periodo);

        if (DocumentoPublicacion::query()->where('codigo', $codigo)->exists()) {
            throw ValidationException::withMessages([
                'periodo' => 'Ya existe una publicación para este período.',
            ]);
        }

        $archivoPath = $request->file('archivo')->store('documentos/recibos', 'local');

        if (! is_string($archivoPath) || $archivoPath === '') {
            throw ValidationException::withMessages([
                'archivo' => 'No se pudo guardar el PDF. Intentá nuevamente.',
            ]);
        }

        $creados = 0;

        try {
            DB::transaction(function () use ($codigo, $periodo, $archivoPath, &$creados, $documentoService): void {
                $publicacion = DocumentoPublicacion::query()->create([
                    'codigo' => $codigo,
                    'titulo' => "Recibo de haberes · {$periodo}",
                    'descripcion' => "Recibo ficticio de prueba correspondiente al período {$periodo}.",
                    'periodo' => $periodo,
                    'archivo_path' => $archivoPath,
                    'fecha_publicacion' => now()->toDateString(),
                    'requiere_firma' => true,
                    'activo' => true,
                    'es_ejemplo' => true,
                ]);

                User::query()
                    ->where('role', 'empleado')
                    ->orderBy('id')
                    ->chunkById(200, function ($usuarios) use ($publicacion, $documentoService, &$creados): void {
                        foreach ($usuarios as $usuario) {
                            $creados += (int) $documentoService->asignarPublicacionAUsuario($publicacion, $usuario);
                        }
                    });
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($archivoPath);

            throw $exception;
        }

        return redirect()
            ->route('rrhh.recibos')
            ->with('status', "Recibo publicado y asignado a {$creados} cuentas actuales. Las futuras cuentas de empleados lo recibirán al registrarse.");
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
