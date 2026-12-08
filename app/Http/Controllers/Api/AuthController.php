<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DiditUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RecuperarAccesoRequest;
use App\Models\User;
use App\Services\RecuperarAccesoService;
use App\Support\UserPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', mb_strtolower((string) $request->validated('email')))
            ->first();

        if ($user === null || ! Hash::check((string) $request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['email' => 'Credenciales incorrectas.']);
        }

        $token = $user->createToken((string) ($request->validated('device_name') ?? 'gandia-app'))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => UserPayload::format($user),
        ]);
    }

    public function recoverAccess(
        RecuperarAccesoRequest $request,
        RecuperarAccesoService $recuperarAcceso,
    ): JsonResponse {
        try {
            $foto = $request->file('foto_biometrica');
            if (! $foto instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'foto_biometrica' => 'Tomá una foto para validar tu identidad.',
                ]);
            }

            $datos = $request->validated();
            unset($datos['foto_biometrica']);

            $recuperarAcceso->recuperar(
                $datos,
                $foto,
                (string) $request->ip(),
            );
        } catch (DiditUnavailableException $exception) {
            Log::warning('Servicio de identidad no disponible durante recuperación de acceso.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'No se pudo validar la identidad en este momento. Intentá nuevamente más tarde.',
            ], 503);
        }

        return response()->json([
            'message' => $request->validated('tipo') === 'password'
                ? 'Contraseña actualizada. Iniciá sesión con tu nueva contraseña.'
                : 'Clave de firma actualizada correctamente.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada']);
    }
}
