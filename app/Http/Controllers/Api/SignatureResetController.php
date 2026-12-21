<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SignatureResetRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SignatureResetController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $pendiente = SignatureResetRequest::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->exists();

        if ($pendiente) {
            return response()->json([
                'message' => 'Ya tienes una solicitud de reseteo pendiente.',
            ], 422);
        }

        SignatureResetRequest::query()->create([
            'user_id' => $request->user()->id,
            'reason' => $datos['reason'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Solicitud enviada. Un administrador debe aprobarla.',
        ], 201);
    }
}
