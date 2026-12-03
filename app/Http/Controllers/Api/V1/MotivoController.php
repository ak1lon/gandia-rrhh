<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Motivo;
use Illuminate\Http\JsonResponse;

class MotivoController extends Controller
{
    public function index(): JsonResponse
    {
        $motivos = Motivo::query()
            ->where('activo', true)
            ->orderBy('descripcion')
            ->get(['id', 'codigo', 'descripcion', 'activo']);

        return response()->json(['motivos' => $motivos]);
    }
}
